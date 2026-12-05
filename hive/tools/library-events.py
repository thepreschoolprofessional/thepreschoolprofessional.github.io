#!/usr/bin/env python3
"""Pull kids' (ages 0-5) library events into hive/library-events.js for the
Parent Portal "Things to Do" card.

Sources (official library calendars, nothing typed by hand):
  Sanford  -> Seminole County Public Library, North Branch (150 N. Palmetto Ave, Sanford)
              https://seminolecounty.librarycalendar.com/events/month  (JSON feed, branch 100)
  DeLand 2 -> Volusia County Public Library, DeLand Regional Library (130 E. Howry Ave, DeLand)
              https://volusialibrary.libcal.com/calendar?cid=19699     (LibCal, calendar 19699)

Usage:  python3 -I hive/tools/library-events.py 2026-12-01 2027-01-31
Writes hive/library-events.js. If a calendar can't be read, the script stops
with an error and writes nothing, so old events are never mixed with guesses.
"""
import datetime, html, json, os, re, sys, urllib.request

UA = {'User-Agent': 'Mozilla/5.0 (parent-portal library events)'}
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'library-events.js')


def get(url):
    req = urllib.request.Request(url, headers=UA)
    with urllib.request.urlopen(req, timeout=45) as r:
        return json.load(r)


def clean(s):
    s = re.sub(r'<[^>]+>', ' ', s or '')
    return re.sub(r'\s+', ' ', html.unescape(s).replace('\xa0', ' ')).strip()


def t12(hhmm):
    h, m = int(hhmm[:2]), hhmm[3:5]
    return '%d:%s %s' % ((h % 12) or 12, m, 'PM' if h >= 12 else 'AM')


AGE_RE = re.compile(r'(birth to \d+ months|ages? \d+\s*(?:months?|years?)?\s*(?:-|to)\s*\d+\s*(?:months?|years?)?|ages? \d+\s*\+|ages \d+-\d+|all ages)', re.I)


def ages_from(text):
    m = AGE_RE.search(text or '')
    if not m:
        return ''
    a = m.group(1)
    a = re.sub(r'^birth', 'Birth', a)
    a = re.sub(r'^age', 'Age', a)
    a = a.replace(' to ', '–').replace('-', '–')
    a = a[0].upper() + a[1:]
    return a


# ---------- Seminole County (Sanford) ----------
SEM_FEED = 'https://seminolecounty.librarycalendar.com/events/feed/json?branches%5B100%5D=100&age_groups%5B{}%5D={}'
SEM_SKIP = re.compile(r'tween|teen|adults? only|for adults|ages? (?:[6-9]|1\d)\s*(?:-|to)\s*\d')


def seminole(start, end):
    seen, evs, closed = set(), [], []
    for gid in (67, 105):  # Kids, Families
        for e in get(SEM_FEED.format(gid, gid)):
            if e['id'] in seen:
                continue
            seen.add(e['id'])
            day = e['start_date'][:10]
            if not (start <= day <= end):
                continue
            title = re.sub(r'\s*-\s*North$', '', e['title'].strip())
            desc = clean(' '.join((e.get('program_description') or {}).values()) + ' ' + (e.get('description') or ''))
            if 'closing' in title.lower():
                closed.append({'date': day, 'title': title, 'note': desc})
                continue
            if SEM_SKIP.search(title.lower()) or SEM_SKIP.search(desc.lower()):
                continue
            ages = ages_from(desc) or ages_from(title) or ', '.join((e.get('age_group') or {}).values())
            m5 = re.search(r'ages? (\d+)(?!\s*months)', ages, re.I)
            if m5 and int(m5.group(1)) > 5:
                continue
            evs.append({'date': day, 'start': t12(e['start_date'][11:16]), 'end': t12(e['end_date'][11:16]),
                        'title': title, 'ages': ages, 'register': bool(e.get('registration_enabled')),
                        'url': e['url']})
    return evs, closed


# ---------- Volusia County (DeLand) ----------
VOL_LIST = 'https://volusialibrary.libcal.com/ajax/calendar/list?c=19699&date={}&perpage=200&page=1&audience=&cats=&camps=&inc=0'
VOL_KIDS = {7949: 'Babies', 7950: 'Toddlers', 7838: 'Preschool'}


def _dt(x):
    return datetime.datetime.strptime(x, '%Y-%m-%d %H:%M:%S')


def slot(prev, ev):
    """True when ev is another short sign-up slot of the same program (or sits inside prev)."""
    if prev['_e'] >= ev['_e'] or prev['_e'] > ev['_s']:
        return True
    short = (_dt(ev['_e']) - _dt(ev['_s'])).seconds <= 20 * 60
    return short and (_dt(ev['_s']) - _dt(prev['_e'])).seconds <= 15 * 60


def volusia(start, end):
    evs = []
    d, last = datetime.date.fromisoformat(start), datetime.date.fromisoformat(end)
    while d <= last:
        for r in get(VOL_LIST.format(d))['results']:
            if r['startdt'][:10] != str(d):
                continue
            aud = [VOL_KIDS[a['id']] for a in (r.get('audiences') or []) if a['id'] in VOL_KIDS]
            if not aud:
                continue
            title = r['title'].strip()
            if title.isupper():
                title = title.title()
            ages = ages_from(clean(r.get('description'))) or ' & '.join(aud)
            ev = {'date': str(d), 'start': r['start'], 'end': r['end'], 'title': title, 'ages': ages,
                  'register': bool(r.get('registration_enabled')), 'url': r['url'], '_s': r['startdt'], '_e': r['enddt']}
            prev = evs[-1] if evs else None
            # Back-to-back signup slots (e.g. "Tales with Tails" 15-minute reading slots) -> one line.
            if prev and prev['date'] == ev['date'] and prev['title'] == title and slot(prev, ev):
                prev['end'] = max(prev['end'], ev['end'], key=lambda x: datetime.datetime.strptime(x, '%I:%M %p'))
                prev['register'] = prev['register'] or ev['register']
                prev['slots'] = True
                prev['_e'] = max(prev['_e'], ev['_e'])
                continue
            evs.append(ev)
        d += datetime.timedelta(days=1)
    for e in evs:
        e.pop('_s', None)
        e.pop('_e', None)
    return evs


def main():
    start, end = sys.argv[1], sys.argv[2]
    sem, sem_closed = seminole(start, end)
    vol = volusia(start, end)
    if not sem or not vol:
        sys.exit('A library calendar returned no kids events (Sanford %d, DeLand %d). Nothing written.' % (len(sem), len(vol)))
    data = {
        'updated': datetime.date.today().isoformat(),
        'from': start, 'to': end,
        'schools': {
            'Sanford': {
                'library': 'North Branch Library (Seminole County Public Library)',
                'address': '150 N. Palmetto Ave., Sanford',
                'source': 'https://seminolecounty.librarycalendar.com/events/month?branches%5B100%5D=100&age_groups%5B67%5D=67',
                'events': sorted(sem, key=lambda e: (e['date'], datetime.datetime.strptime(e['start'], '%I:%M %p'))),
                'closed': sem_closed,
            },
            'DeLand 2': {
                'library': 'DeLand Regional Library (Volusia County Public Library)',
                'address': '130 E. Howry Ave., DeLand',
                'source': 'https://volusialibrary.libcal.com/calendar?cid=19699&t=m',
                'events': vol,
                'closed': [],
            },
        },
    }
    with open(OUT, 'w') as f:
        f.write('/* Kids (ages 0-5) library events for the Parent Portal "Things to Do" card.\n'
                '   Pulled from the libraries\' official online calendars by hive/tools/library-events.py.\n'
                '   Do not type events in by hand: re-run the script instead. */\n')
        f.write('window.LIB_EVENTS = ' + json.dumps(data, indent=1, ensure_ascii=False) + ';\n')
    print('Sanford %d events (%d closings), DeLand %d events -> %s' % (len(sem), len(sem_closed), len(vol), os.path.normpath(OUT)))


if __name__ == '__main__':
    main()
