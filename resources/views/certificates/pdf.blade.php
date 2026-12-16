{{-- Certificate PDF. Rendered by App\Services\CertificateService through dompdf, which
     supports a limited CSS subset: no flexbox, no grid, no CSS variables. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Certificate {{ $certificate->certificate_number }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }

        * { margin: 0; padding: 0; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #16181d;
            background: #fbfaf7;
        }

        /* dompdf resolves percentages and absolute offsets against the page box,
           not against a fixed-width wrapper, so the certificate is laid out
           directly on the paper with @page providing the margins. */
        .page {
            position: relative;
            width: 100%;
            height: 100%;
        }

        /* Gold corner brackets that frame the page. */
        .corner {
            position: absolute;
            width: 22mm;
            height: 22mm;
            border-color: #c9a227;
            border-style: solid;
            border-width: 0;
        }
        .corner.tl { top: 8mm;    left: 8mm;  border-top-width: 1.2pt; border-left-width: 1.2pt; }
        .corner.tr { top: 8mm;    right: 8mm; border-top-width: 1.2pt; border-right-width: 1.2pt; }
        .corner.bl { bottom: 8mm; left: 8mm;  border-bottom-width: 1.2pt; border-left-width: 1.2pt; }
        .corner.br { bottom: 8mm; right: 8mm; border-bottom-width: 1.2pt; border-right-width: 1.2pt; }

        /* A thin rule just inside the corners. */
        .inner {
            position: absolute;
            top: 11mm;
            left: 11mm;
            right: 11mm;
            bottom: 11mm;
            border: 0.4pt solid #e0d9c6;
        }

        .content {
            position: absolute;
            top: 28mm;
            left: 24mm;
            right: 24mm;
            text-align: center;
        }

        .logo { height: 17mm; width: auto; }

        .brand {
            font-size: 11pt;
            letter-spacing: 3pt;
            text-transform: uppercase;
            color: #8a6d1a;
            margin-top: 2mm;
        }

        .tagline {
            font-size: 8pt;
            letter-spacing: 1.2pt;
            color: #7a7568;
            margin-top: 1.5mm;
        }

        .rule {
            width: 42mm;
            height: 1pt;
            background: #c9a227;
            margin: 6mm auto 5mm auto;
        }

        /* The recipient name gets the most emphasis on the page. */
        .name {
            font-size: 34pt;
            font-weight: bold;
            color: #16181d;
            margin-top: 4mm;
            line-height: 1.15;
        }

        .name-line {
            width: 110mm;
            height: 0.5pt;
            background: #cfc7b4;
            margin: 2mm auto 0 auto;
        }

        .body {
            font-size: 10.5pt;
            color: #4a463c;
            margin-top: 4mm;
            line-height: 1.5;
        }

        .course {
            font-size: 17pt;
            font-weight: bold;
            color: #8a6d1a;
            margin-top: 2.5mm;
            line-height: 1.3;
        }

        .seal-table {
            width: 26mm;
            margin: 8mm auto 0 auto;
            border-collapse: separate;
        }

        .seal-table td {
            width: 26mm;
            height: 26mm;
            text-align: center;
            vertical-align: middle;
        }

        /* A gold rosette under the course title, closing the upper block.
           dompdf renders a circle reliably when the box is a table cell with
           equal width and height, so the ring is drawn as a bordered round
           box and the wording is kept short enough to fit inside it. */
        .seal {
            border: 0.8pt solid #c9a227;
            border-radius: 13mm;
            text-align: center;
            vertical-align: middle;
            font-size: 5pt;
            letter-spacing: 0.4pt;
            text-transform: uppercase;
            color: #8a6d1a;
            line-height: 1.4;
        }

        /* Keeps the two words inside the ring. */
        .seal span { display: block; }

        .meta {
            position: absolute;
            bottom: 16mm;
            left: 20mm;
            right: 20mm;
        }

        /* Gold corner brackets that frame the page. */
        .corner {
            position: absolute;
            width: 22mm;
            height: 22mm;
            border-color: #c9a227;
            border-style: solid;
            border-width: 0;
        }
        .corner.tl { top: 8mm;  left: 8mm;    border-top-width: 1.2pt; border-left-width: 1.2pt; }
        .corner.tr { top: 8mm;  right: 8mm;   border-top-width: 1.2pt; border-right-width: 1.2pt; }
        .corner.bl { bottom: 8mm; left: 8mm;  border-bottom-width: 1.2pt; border-left-width: 1.2pt; }
        .corner.br { bottom: 8mm; right: 8mm; border-bottom-width: 1.2pt; border-right-width: 1.2pt; }

        .inner {
            position: absolute;
            top: 11mm;
            left: 11mm;
            right: 11mm;
            bottom: 11mm;
            border: 0.4pt solid #e0d9c6;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table td {
            width: 33.33%;
            vertical-align: top;
            text-align: center;
        }

        .label {
            font-size: 7pt;
            letter-spacing: 1.6pt;
            text-transform: uppercase;
            color: #8a8578;
        }

        .value {
            font-size: 10pt;
            color: #16181d;
            margin-top: 1.5mm;
        }

        .verify {
            font-size: 7.5pt;
            color: #7a7568;
            margin-top: 1mm;
        }

        .verify-url {
            font-size: 7.5pt;
            color: #7a7568;
            /* Keep the verification URL on a single line: the certificate
               number is the meaningful part and must not be split. */
            white-space: nowrap;
            word-wrap: normal;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="corner tl"></div>
        <div class="corner tr"></div>
        <div class="corner bl"></div>
        <div class="corner br"></div>
        <div class="inner"></div>

        <div class="content">
            @if($logo)
                <img src="{{ $logo }}" class="logo" alt="">
            @endif

            <div class="brand">{{ $brandName }}</div>
            <div class="tagline">{{ $brandTagline }}</div>

            <div class="rule"></div>

            <div class="pretitle">Certificate of Completion</div>

            <div class="name">{{ $certificate->recipient_name }}</div>
            <div class="name-line"></div>

            <div class="body">has successfully completed all lessons of</div>

            <div class="course">{{ $certificate->course_title }}</div>

            <table class="seal-table">
                <tr>
                    <td class="seal">
                        <span>Certified</span>
                        <span>Completion</span>
                    </td>
                </tr>
            </table>
        </div>

        <div class="meta">
            <table class="meta-table">
                <tr>
                    <td>
                        <div class="label">Issued on</div>
                        <div class="value">{{ $certificate->issued_at->format('d F Y') }}</div>
                    </td>
                    <td>
                        <div class="label">Certificate No</div>
                        <div class="value">{{ $certificate->certificate_number }}</div>
                        <div class="verify">Verify at</div>
                        <div class="verify-url">{{ $verificationUrl }}</div>
                    </td>
                    <td>
                        <div class="label">Authorised by</div>
                        <div class="value">{{ setting('mentor.name', 'Trust Income Idea') }}</div>
                        <div class="verify">{{ setting('mentor.role', 'Professional Forex Trader') }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
