<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>রেশমা ইন্টারন্যাশনাল স্কুল — পরিচয়পত্র</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body {
            font-family: "Noto Sans Bengali", "Kalpurush", "SolaimanLipi", Arial, sans-serif;
            background: #e5e7eb;
        }
        body { min-height: 100vh; }

        :root {
            --primary: #a31c42;
            --dark: #8c1d30;
            --light: #ea3c3a;
        }

        .page {
            min-height: 100vh;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            gap: 5mm; padding: 8mm;
        }

        /* ── Toolbar (screen only) ── */
        .toolbar {
            display: flex; flex-wrap: wrap;
            align-items: center; justify-content: center;
            gap: 3mm;
        }
        .toolbar button {
            font-family: inherit;
            font-size: 14px; font-weight: 700;
            color: #fff; border: 0; border-radius: 2.5mm;
            padding: 2.6mm 6mm; cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }
        .btn-print { background: #2563eb; }
        .btn-print:hover { background: #1d4ed8; }
        .btn-pdf { background: #059669; }
        .btn-pdf:hover { background: #047857; }
        .toolbar button:disabled { background: #9ca3af; cursor: wait; }
        .hint { width: 100%; text-align: center; font-size: 12px; color: #6b7280; }

        /* ── Card (vertical, ID-1 portrait) ── */
        .card {
            width: 54mm;
            height: 85.6mm;
            background: #fff;
            border-radius: 3mm;
            overflow: hidden;
            box-shadow: 0 6px 28px rgba(0, 0, 0, 0.28);
            display: flex;
            flex-direction: column;
        }

        .card-header {
            background: linear-gradient(90deg, #3e0d16, #5a1220 45%, #8c1d30);
            color: #fff;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.1mm;
            padding: 3mm 3mm 2.5mm;
            flex-shrink: 0;
        }
        .card-header .brand { display: flex; align-items: center; gap: 2mm; }
        .card-header .brand img { width: 6.5mm; height: 6.5mm; object-fit: contain; }
        .card-header .bn-name { font-size: 10px; font-weight: 700; line-height: 1.2; text-align: center; }
        .card-header .en-name {
            font-size: 5.5px; color: rgba(255, 255, 255, 0.75);
            letter-spacing: 0.8px; text-transform: uppercase; margin-top: 0.4mm;
        }

        .card-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 2.6mm 3.2mm 2mm;
            min-height: 0;
        }

        .photo {
            width: 24mm;
            height: 26mm;
            border-radius: 2.4mm;
            border: 0.8mm solid #f0e2e5;
            background: #faf4f5;
            overflow: hidden;
            flex-shrink: 0;
        }
        .photo img { width: 100%; height: 100%; object-fit: cover; }
        .photo .placeholder {
            width: 100%; height: 100%;
            display: flex; align-items: center; justify-content: center;
            color: #a31c42; font-size: 26px; font-weight: 700;
        }

        .student-name {
            margin-top: 1.8mm;
            font-size: 12px; font-weight: 800; color: #1f1416;
            line-height: 1.25; text-align: center;
            width: 100%;
            overflow: hidden;
        }

        .info {
            width: 100%;
            margin-top: 1.8mm;
            border-collapse: collapse;
        }
        .info td { font-size: 7.5px; padding: 0.7mm 0; vertical-align: top; }
        .info td.k { color: #8b7c80; white-space: nowrap; width: 1%; padding-right: 2mm; }
        .info td.v { color: #2b1d20; font-weight: 600; }

        .qr-row {
            margin-top: auto;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 2mm;
            border-top: 0.3mm solid #f0e6e8;
            padding-top: 1.4mm;
        }
        .qr-box {
            background: #fff;
            border: 0.3mm solid #eee;
            border-radius: 1.2mm;
            padding: 0.7mm;
            flex-shrink: 0;
        }
        .qr-box img { width: 13mm; height: 13mm; display: block; }
        .qr-caption { font-size: 6.5px; color: #7a6a6e; line-height: 1.5; text-align: right; }
        .qr-caption strong { color: var(--primary); font-size: 7px; display: block; }

        @page { size: 54mm 85.6mm; margin: 0; }

        @media print {
            body { background: #fff; }
            .page { min-height: auto; padding: 0; gap: 0; }
            .toolbar { display: none !important; }
            .card {
                box-shadow: none; border-radius: 0;
                width: 54mm; height: 85.6mm;
                -webkit-print-color-adjust: exact; print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="toolbar no-print">
            <button type="button" id="printCardBtn" class="btn-print">প্রিন্ট করুন - Print</button>
            <button type="button" id="downloadCardBtn" class="btn-pdf">পিডিএফ ডাউনলোড করুন - Download PDF</button>
            <p id="downloadCardHint" class="hint" role="status" aria-live="polite"></p>
        </div>

        <div class="card" id="student-id-card">
            <div class="card-header">
                <div class="brand">
                    <img src="{{ asset('logo-white.png') }}" alt="লোগো">
                    <div class="bn-name">রেশমা ইন্টারন্যাশনাল স্কুল</div>
                </div>
                <div class="en-name">Resma International School</div>
            </div>

            <div class="card-body">
                <div class="photo">
                    @if($photoUrl)
                        <img src="{{ $photoUrl }}" alt="ছবি">
                    @else
                        <div class="placeholder">{{ $photoFallback }}</div>
                    @endif
                </div>

                <div class="student-name">{{ mb_strtoupper((string) $name, 'UTF-8') }}</div>

                <table class="info">
                    <tr>
                        <td class="k">শ্রেণি</td>
                        <td class="v">{{ $className }}@if($section)({{ $section }})@endif</td>
                    </tr>
                    <tr>
                        <td class="k">রোল নং</td>
                        <td class="v">{{ $rollNo ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="k">জন্ম</td>
                        <td class="v">{{ $dob?->format('d/m/Y') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="k">রক্ত</td>
                        <td class="v">{{ $bloodGroup ?? '-' }}</td>
                    </tr>
                </table>

                <div class="qr-row">
                    <div class="qr-box">
                        <img src="{{ $qrCode }}" alt="QR">
                    </div>
                    <div class="qr-caption">
                        <strong>ইস্যু</strong>
                        {{ now()->format('d/m/Y') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Download PDF Script (self-hosted, mirrors the scholarship sheet) --}}
    <script src="{{ asset('vendor/html2pdf.bundle.min.js') }}" defer></script>
    <script nonce="{{ $cspNonce }}">
        document.addEventListener('DOMContentLoaded', function () {
            var printBtn = document.getElementById('printCardBtn');
            var downloadBtn = document.getElementById('downloadCardBtn');
            var hint = document.getElementById('downloadCardHint');
            var card = document.getElementById('student-id-card');

            if (printBtn) {
                printBtn.addEventListener('click', function () {
                    window.print();
                });
            }

            if (!downloadBtn || !card) {
                return;
            }

            var idleLabel = downloadBtn.textContent;

            var restore = function (message) {
                downloadBtn.disabled = false;
                downloadBtn.textContent = idleLabel;
                if (hint) {
                    hint.textContent = message || '';
                }
            };

            // Resolves once every font and image the card needs is usable, so the
            // rasterised clone does not fall back to a font that cannot shape Bangla.
            var settle = function () {
                var waits = [];

                if (document.fonts && document.fonts.ready) {
                    waits.push(document.fonts.ready);
                }

                Array.prototype.forEach.call(document.images, function (img) {
                    if (img.decode) {
                        waits.push(img.decode().catch(function () { }));
                    } else if (!img.complete) {
                        waits.push(new Promise(function (resolve) {
                            img.addEventListener('load', resolve, { once: true });
                            img.addEventListener('error', resolve, { once: true });
                        }));
                    }
                });

                return Promise.all(waits);
            };

            if (typeof window.html2pdf !== 'function') {
                downloadBtn.disabled = true;
                restore('পিডিএফ ডাউনলোডের জন্য প্রয়োজনীয় ফাইলটি লোড হয়নি। প্রিন্ট অপশনটি ব্যবহার করুন।');

                return;
            }

            downloadBtn.addEventListener('click', function () {
                var filename = 'id-card-{{ $fileSlug }}.pdf';

                downloadBtn.disabled = true;
                downloadBtn.textContent = 'পিডিএফ ডাউনলোড হচ্ছে - Downloading PDF...';
                if (hint) {
                    hint.textContent = '';
                }

                settle().then(function () {
                    return window.html2pdf().set({
                        margin: 0,
                        filename: filename,
                        image: { type: 'jpeg', quality: 0.98 },
                        html2canvas: {
                            scale: 3,
                            useCORS: true,
                            backgroundColor: '#ffffff',
                            logging: false,
                            scrollX: 0,
                            scrollY: 0,
                            onclone: function (doc) {
                                var reset = doc.createElement('style');
                                reset.textContent =
                                    '*, *::before, *::after { letter-spacing: normal !important; word-spacing: normal !important; }';
                                doc.head.appendChild(reset);
                            }
                        },
                        jsPDF: { unit: 'mm', format: [54, 85.6], orientation: 'portrait' },
                        pagebreak: { mode: ['avoid-all'] },
                        enableLinks: false
                    }).from(card)
                        .toContainer()
                        .toCanvas()
                        .toImg()
                        .toPdf()
                        .get('pdf')
                        .then(function (pdf) {
                            while (pdf.internal.getNumberOfPages() > 1) {
                                pdf.deletePage(pdf.internal.getNumberOfPages());
                            }

                            pdf.save(filename);
                            restore();
                        });
                }).catch(function (error) {
                    restore('পিডিএফ ডাউনলোড করা যায়নি। প্রিন্ট অপশনটি ব্যবহার করুন।');

                    if (window.console) {
                        window.console.error(error);
                    }
                });
            });
        });
    </script>
</body>
</html>