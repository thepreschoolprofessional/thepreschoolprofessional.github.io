/* THE HIVE — one-page Staff Meeting agenda + DCF training sign-in record (12/12/26, Mrs. Bear, both schools).
   SM_PDF(meeting, opts) -> jsPDF doc. Needs jspdf.umd.min.js.
   meeting = {school, date:'YYYY-MM-DD', start:'17:30', end:'18:30', ledBy, review, topic:{title, cite, area, points[]}, sigs:[{name, date, sig(dataURL)}]}
   opts.blankRows = how many empty sign lines to add (default: fill the page). Used by staff-meeting.html and the monthly task. */
(function(){
  function hm(t){ var p = String(t || '17:30').split(':'); return (+p[0]) * 60 + (+p[1] || 0); }
  function clock(m){ var h = Math.floor(m / 60), mi = m % 60, ap = h >= 12 ? 'PM' : 'AM', h12 = h % 12 || 12; return h12 + ':' + (mi < 10 ? '0' : '') + mi + ' ' + ap; }
  function clockShort(m){ var h = Math.floor(m / 60), mi = m % 60, h12 = h % 12 || 12; return h12 + ':' + (mi < 10 ? '0' : '') + mi; }
  function longDate(d){ var x = new Date(d + 'T12:00:00'); return x.toLocaleDateString('en-US', {weekday:'long', month:'long', day:'numeric', year:'numeric'}); }
  function usDate(d){ var p = String(d || '').split('-'); return p.length === 3 ? (+p[1]) + '/' + (+p[2]) + '/' + p[0] : ''; }
  window.SM_TIMES = function(m){
    var s = hm(m.start), e = hm(m.end); if (e <= s) e = s + 60; var tot = e - s, tr = Math.max(15, tot - 30);
    return [{t:s, mins:5, k:'welcome'}, {t:s + 5, mins:20, k:'review'}, {t:s + 25, mins:tr, k:'training'}, {t:s + 25 + tr, mins:Math.max(5, tot - 25 - tr), k:'close'}, {t:e, k:'end'}];
  };
  window.SM_CLOCK = clock;
  window.SM_PDF = function(m, opts){
    opts = opts || {};
    var J = window.jspdf.jsPDF, doc = new J({unit:'pt', format:'letter'});
    var W = 612, L = 48, R = W - 48, y = 46, tp = m.topic || {}, T = SM_TIMES(m), totH = ((hm(m.end) - hm(m.start)) || 60) / 60;
    var ink = [43, 33, 24], acc = [93, 64, 55];
    doc.setTextColor.apply(doc, ink);
    doc.setFont('helvetica', 'bold'); doc.setFontSize(12); doc.setTextColor.apply(doc, acc);
    doc.text(String(m.school || ''), W / 2, y, {align:'center'}); y += 22;
    doc.setFontSize(22); doc.setTextColor.apply(doc, ink); doc.text('STAFF MEETING', W / 2, y, {align:'center'}); y += 20;
    doc.setFont('helvetica', 'normal'); doc.setFontSize(12.5);
    doc.text(longDate(m.date) + '   |   ' + clock(hm(m.start)) + ' - ' + clock(hm(m.end)), W / 2, y, {align:'center'}); y += 16;
    if (m.ledBy){ doc.text('Led by: ' + m.ledBy, W / 2, y, {align:'center'}); y += 16; }
    doc.setFont('helvetica', 'bold'); doc.setFontSize(10.5); doc.setTextColor(46, 125, 50);
    doc.text('DCF in-service training: ' + (totH === 1 ? '1 clock-hour' : totH.toFixed(1).replace(/\.0$/, '') + ' clock-hours') + ' for each staff member who attends and signs below', W / 2, y, {align:'center'}); y += 8;
    doc.setDrawColor.apply(doc, acc); doc.setLineWidth(1.2); doc.line(L, y, R, y); y += 18;
    doc.setTextColor.apply(doc, ink);
    function item(t, mins, head, lines, bullets){
      doc.setFont('helvetica', 'bold'); doc.setFontSize(12);
      doc.text(clockShort(t), L, y); doc.text(head, L + 52, y);
      doc.setFont('helvetica', 'normal'); doc.setFontSize(10); doc.setTextColor(120, 106, 85); doc.text(mins + ' min', R, y, {align:'right'}); doc.setTextColor.apply(doc, ink);
      y += 14; doc.setFontSize(10.5);
      (lines || []).forEach(function(s){ var w = doc.splitTextToSize(s, R - L - 52); doc.text(w, L + 52, y); y += w.length * 12.5; });
      (bullets || []).forEach(function(s){ var w = doc.splitTextToSize(s, R - L - 66); doc.text('•', L + 54, y); doc.text(w, L + 64, y); y += w.length * 12.5 + 1.5; });
      y += 7;
    }
    item(T[0].t, T[0].mins, 'Welcome and sign-in', ['Everyone prints their name, signs and dates the training record below.']);
    item(T[1].t, T[1].mins, 'Review the Monthly Staff Report', [m.review || 'We go over last month’s Monthly Staff Report together: the Star Chart, attendance and the time clock, cleaning charts and classroom checklists, and building checks.']);
    doc.setFont('helvetica', 'bold'); doc.setFontSize(12);
    item(T[2].t, T[2].mins, 'Training: ' + (tp.title || ''), [(tp.cite ? 'From the Florida DCF Child Care Facility Handbook: ' + String(tp.cite).replace(/^DCF Handbook /, '') + '.' : '') + (tp.area ? ' In-service area: ' + tp.area + '.' : '')], tp.points || []);
    item(T[3].t, T[3].mins, 'Questions, review and sign the training record', ['Questions from staff. Each person confirms they attended the full meeting and the training.']);
    // sign-in table
    y += 2; doc.setFont('helvetica', 'bold'); doc.setFontSize(12); doc.text('Training record: staff attendance', L, y); y += 6;
    var c1 = L, c2 = L + 210, c3 = R - 92, rowH = 27, sigs = (m.sigs || []).slice();
    function header(){ doc.setFillColor(55, 45, 38); doc.rect(L, y, R - L, 18, 'F'); doc.setTextColor(255, 255, 255); doc.setFontSize(10.5); doc.text('Print name', c1 + 6, y + 12.5); doc.text('Signature', c2 + 6, y + 12.5); doc.text('Date', c3 + 6, y + 12.5); doc.setTextColor.apply(doc, ink); y += 18; }
    function footer(){ doc.setFont('helvetica', 'normal'); doc.setFontSize(8.5); doc.setTextColor(120, 106, 85);
      doc.text((m.school || '') + ' | Staff Meeting ' + usDate(m.date) + ' | Training: ' + (tp.title || '') + ' | Filed in the DCF Vault (kept 5 years) and in each staff member’s Staff File', W / 2, 770, {align:'center', maxWidth:R - L}); doc.setTextColor.apply(doc, ink); }
    header();
    var fill = opts.blankRows != null ? opts.blankRows : Math.max(0, Math.floor((748 - y) / rowH) - sigs.length);
    var rows = sigs.concat(new Array(Math.max(0, fill)).fill(null));
    rows.forEach(function(s){
      if (y + rowH > 752){ footer(); doc.addPage(); y = 50; header(); }
      doc.setDrawColor(180, 165, 140); doc.setLineWidth(.6); doc.rect(c1, y, R - L, rowH); doc.line(c2, y, c2, y + rowH); doc.line(c3, y, c3, y + rowH);
      if (s){
        doc.setFont('helvetica', 'normal'); doc.setFontSize(11); doc.text(String(s.name || ''), c1 + 6, y + 17, {maxWidth:c2 - c1 - 10});
        if (s.sig){ try { var ip = doc.getImageProperties(s.sig), mw = c3 - c2 - 10, mh = rowH - 4, k = Math.min(mw / ip.width, mh / ip.height); doc.addImage(s.sig, 'PNG', c2 + 5, y + 2 + (mh - ip.height * k) / 2, ip.width * k, ip.height * k); } catch(e){} }
        doc.text(usDate(s.date), c3 + 6, y + 17);
      }
      y += rowH;
    });
    footer();
    return doc;
  };

  /* Virtual (self-paced) staff meeting: one person's own training record (12/21/26).
     r = {school, month:'YYYY-MM', title, topic:{title, cite, area, points[]}, name, blName, sig, date, startedAt, finishedAt, mins, viewed, total} */
  window.SM_VPDF = function(r){
    var J = window.jspdf.jsPDF, doc = new J({unit:'pt', format:'letter'});
    var W = 612, L = 54, R = W - 54, y = 52, tp = r.topic || {}, ink = [43, 33, 24], acc = [93, 64, 55];
    var mp = String(r.month || '').split('-'), mlabel = mp.length === 2 ? new Date(+mp[0], +mp[1] - 1, 1).toLocaleDateString('en-US', {month:'long', year:'numeric'}) : r.month;
    function ts(t){ var d = new Date(t); return isNaN(d) ? '' : d.toLocaleString('en-US', {month:'numeric', day:'numeric', year:'numeric', hour:'numeric', minute:'2-digit'}); }
    doc.setFont('helvetica', 'bold'); doc.setFontSize(12); doc.setTextColor.apply(doc, acc); doc.text(String(r.school || ''), W / 2, y, {align:'center'}); y += 24;
    doc.setFontSize(22); doc.setTextColor.apply(doc, ink); doc.text('VIRTUAL STAFF MEETING', W / 2, y, {align:'center'}); y += 20;
    doc.setFont('helvetica', 'normal'); doc.setFontSize(12.5); doc.text(mlabel + ' staff meeting  |  self-paced slides', W / 2, y, {align:'center'}); y += 16;
    doc.setFont('helvetica', 'bold'); doc.setFontSize(10.5); doc.setTextColor(46, 125, 50); doc.text('DCF in-service training record  |  Training: ' + (tp.title || ''), W / 2, y, {align:'center'}); y += 8;
    doc.setDrawColor.apply(doc, acc); doc.setLineWidth(1.2); doc.line(L, y, R, y); y += 20; doc.setTextColor.apply(doc, ink);
    function item(n, head, lines, bullets){
      doc.setFont('helvetica', 'bold'); doc.setFontSize(12); doc.text(n + '.', L, y); doc.text(head, L + 20, y); y += 14;
      doc.setFont('helvetica', 'normal'); doc.setFontSize(10.5);
      (lines || []).forEach(function(s){ if (!s) return; var w = doc.splitTextToSize(s, R - L - 20); doc.text(w, L + 20, y); y += w.length * 12.5; });
      (bullets || []).forEach(function(s){ var w = doc.splitTextToSize(s, R - L - 36); doc.text('•', L + 22, y); doc.text(w, L + 32, y); y += w.length * 12.5 + 1.5; });
      y += 8;
    }
    item(1, 'Welcome and shout-outs', ['Staff recognition and this month’s Star.']);
    item(2, 'Review the Monthly Staff Report', [(r.title ? r.title + ': ' : '') + 'the month at a glance, the Star Chart, attendance and the time clock, cleaning charts and classroom checklists, and building checks.']);
    item(3, 'Training: ' + (tp.title || ''), [(tp.cite ? 'From the Florida DCF Child Care Facility Handbook: ' + String(tp.cite).replace(/^DCF Handbook /, '') + '.' : '') + (tp.area ? ' In-service area: ' + tp.area + '.' : '')], tp.points || []);
    item(4, 'Practice, quick check and sign', ['Classroom situations to think through, a true-or-false check, then the staff member signs below.']);
    y += 4; doc.setFont('helvetica', 'bold'); doc.setFontSize(12); doc.text('Completion record', L, y); y += 8;
    var c2 = L + 200, c3 = R - 100, rh = 40;
    doc.setFillColor(55, 45, 38); doc.rect(L, y, R - L, 18, 'F'); doc.setTextColor(255, 255, 255); doc.setFontSize(10.5);
    doc.text('Print name', L + 6, y + 12.5); doc.text('Signature', c2 + 6, y + 12.5); doc.text('Date', c3 + 6, y + 12.5); doc.setTextColor.apply(doc, ink); y += 18;
    doc.setDrawColor(180, 165, 140); doc.setLineWidth(.6); doc.rect(L, y, R - L, rh); doc.line(c2, y, c2, y + rh); doc.line(c3, y, c3, y + rh);
    doc.setFont('helvetica', 'normal'); doc.setFontSize(11.5); doc.text(String(r.name || ''), L + 6, y + 24, {maxWidth:c2 - L - 10});
    if (r.sig){ try { var ip = doc.getImageProperties(r.sig), mw = c3 - c2 - 10, mh = rh - 6, k = Math.min(mw / ip.width, mh / ip.height); doc.addImage(r.sig, 'PNG', c2 + 5, y + 3 + (mh - ip.height * k) / 2, ip.width * k, ip.height * k); } catch(e){} }
    var dp = String(r.date || '').split('-'); doc.text(dp.length === 3 ? (+dp[1]) + '/' + (+dp[2]) + '/' + dp[0] : '', c3 + 6, y + 24); y += rh + 18;
    doc.setFontSize(10.5);
    [['Started', ts(r.startedAt)], ['Finished and signed', ts(r.finishedAt)], ['Time spent', (r.mins || 1) + ((r.mins || 1) === 1 ? ' minute' : ' minutes')], ['Slides viewed', (r.viewed || 0) + ' of ' + (r.total || 0)], ['Identity', 'Signed with their own Bear Line clock-in PIN (' + (r.blName || r.name || '') + ')']].forEach(function(a){
      doc.setFont('helvetica', 'bold'); doc.text(a[0] + ':', L, y); doc.setFont('helvetica', 'normal'); doc.text(String(a[1]), L + 130, y); y += 15; });
    doc.setFont('helvetica', 'normal'); doc.setFontSize(8.5); doc.setTextColor(120, 106, 85);
    doc.text((r.school || '') + ' | Virtual Staff Meeting ' + mlabel + ' | Training: ' + (tp.title || '') + ' | Filed in the DCF Vault (kept 5 years) and in this staff member’s Staff File', W / 2, 770, {align:'center', maxWidth:R - L});
    return doc;
  };
})();
