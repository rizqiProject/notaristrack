{{--
  Kepala bersama untuk halaman cetak (panduan dan persiapan).
  Memakai token sistem desain dari ui.css; tata letak A4 diatur di sini.
  Pakai di dalam <head>, lalu bungkus isi dengan <main class="print-page">.
--}}
@include('partials.studio-head')
<style>
  @page { size: A4; margin: 16mm 16mm 18mm; }
  body { background: var(--paper); padding: var(--sp-6) var(--sp-4); }
  .print-page { max-width: 760px; margin: 0 auto; padding: var(--sp-7) var(--sp-7) var(--sp-6); background: var(--bg); border: 1px solid var(--line); border-radius: var(--r-lg); box-shadow: var(--shadow); font-size: 14px; }
  .print-tools { max-width: 760px; margin: 0 auto var(--sp-4); display: flex; gap: var(--sp-3); flex-wrap: wrap; }
  .print-page > header { padding-bottom: var(--sp-5); margin-bottom: var(--sp-5); border-bottom: 1px solid var(--line-strong); }
  .print-page > header .kicker { margin-bottom: var(--sp-2); }
  .print-page h1 { font-family: var(--font-display); font-weight: 500; font-size: 28px; margin: 0 0 var(--sp-2); }
  .print-page h2 { font-family: var(--font-display); font-weight: 500; font-size: 18px; margin: var(--sp-6) 0 var(--sp-3); break-after: avoid; }
  .print-page p, .print-page li { color: var(--ink-soft); line-height: 1.6; }
  .print-page ol, .print-page ul { padding-left: 20px; margin: 0; }
  .print-page li { margin-bottom: 6px; }
  .print-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
  .print-table th { padding: 0 10px 8px 0; text-align: left; font-family: var(--font-mono); font-size: 10.5px; font-weight: 500; letter-spacing: .06em; text-transform: uppercase; color: var(--ink-mute); border-bottom: 1px solid var(--line-strong); }
  .print-table td { padding: 10px 10px 10px 0; border-bottom: 1px solid var(--line); vertical-align: top; }
  .print-table tr { break-inside: avoid; }
  .print-table small { color: var(--ink-mute); }
  .print-box { display: inline-block; width: 14px; height: 14px; border: 1.5px solid var(--ink-soft); border-radius: 2px; }
  .fill-line { display: block; height: 28px; border-bottom: 1px solid var(--line-strong); }
  .fill-row { display: grid; grid-template-columns: 2fr 1fr; gap: var(--sp-5); margin: var(--sp-4) 0; }
  .fill-row label, .print-q strong { display: block; font-size: 12px; font-weight: 500; color: var(--ink-mute); margin: 0; }
  .print-q { margin-bottom: var(--sp-3); break-inside: avoid; }
  .print-page .data-list { margin: 0; }
  .print-foot { margin-top: var(--sp-6); padding-top: var(--sp-4); border-top: 1px solid var(--line); font-family: var(--font-mono); font-size: 11.5px; color: var(--ink-mute); }
  @media (max-width: 640px) { .print-page { padding: var(--sp-5) var(--sp-4); } .fill-row { grid-template-columns: 1fr; } }
  @media print {
    body { background: #fff; padding: 0; }
    .print-tools { display: none; }
    .print-page { max-width: none; padding: 0; border: 0; box-shadow: none; }
    a { color: inherit; }
  }
</style>
