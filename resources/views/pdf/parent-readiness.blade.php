<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Kesiapan Orang Tua</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            line-height: 1.6;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
        }

        .header h1 {
            color: #007bff;
            margin: 0;
            font-size: 24px;
        }

        .header p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 14px;
        }

        .form-section {
            margin-bottom: 25px;
        }

        .form-section h3 {
            color: #007bff;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }

        .form-item {
            margin-bottom: 15px;
        }

        .form-item strong {
            display: inline-block;
            width: 150px;
            color: #333;
        }

        .form-item span {
            color: #666;
        }

        .statement {
            background-color: #f8f9fa;
            padding: 20px;
            border-left: 4px solid #007bff;
            margin: 20px 0;
        }

        .statement ol {
            margin: 10px 0;
            padding-left: 20px;
        }

        .statement li {
            margin-bottom: 8px;
        }

        .signature-section {
            margin-top: 50px;
            text-align: center;
        }

        .signature-line {
            border-bottom: 1px solid #333;
            width: 300px;
            height: 40px;
            margin: 20px auto;
            display: block;
        }

        .footer {
            margin-top: 50px;
            font-size: 12px;
            color: #666;
            text-align: center;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }

        .date {
            text-align: right;
            margin-bottom: 20px;
            color: #666;
        }

        .checkbox-list {
            margin: 15px 0;
        }

        .checkbox-item {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }

        .checkbox {
            width: 15px;
            height: 15px;
            border: 1px solid #333;
            margin-right: 10px;
            display: inline-block;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>FORM KESIAPAN ORANG TUA</h1>
        <p>Pendaftaran Santri Baru - Tahun Ajaran 2024/2025</p>
    </div>

    <div class="date">
        <strong>Tanggal:</strong> {{ date('d F Y') }}
    </div>

    <div class="form-section">
        <h3>Data Orang Tua/Wali</h3>
        <div class="form-item">
            <strong>Nama Lengkap:</strong> <span>_________________________</span>
        </div>
        <div class="form-item">
            <strong>No. HP:</strong> <span>_________________________</span>
        </div>
    </div>

    <div class="form-section">
        <h3>Pernyataan Kesiapan</h3>
        <div class="statement">
            <p>Saya yang bertanda tangan di bawah ini, sebagai orang tua/wali dari calon santri, dengan ini menyatakan
                bahwa:</p>

            <ol>
                <li>Saya siap mendukung pendidikan anak saya di sekolah ini dengan penuh tanggung jawab</li>
                <li>Saya akan memenuhi semua kewajiban pembayaran sesuai dengan ketentuan yang berlaku</li>
                <li>Saya akan berpartisipasi aktif dalam kegiatan sekolah dan program yang diselenggarakan</li>
                <li>Saya memahami dan menyetujui semua peraturan dan tata tertib sekolah</li>
                <li>Saya akan memberikan dukungan moral dan spiritual kepada anak saya selama proses pembelajaran</li>
                <li>Saya akan menjaga komunikasi yang baik dengan pihak sekolah</li>
                <li>Saya siap mengikuti semua prosedur dan kebijakan yang ditetapkan sekolah</li>
            </ol>
        </div>
    </div>

    <div class="form-section">
        <h3>Komitmen Orang Tua</h3>
        <div class="checkbox-list">
            <div class="checkbox-item">
                <div class="checkbox"></div>
                <span>Saya berkomitmen untuk mendukung proses pembelajaran anak</span>
            </div>
            <div class="checkbox-item">
                <div class="checkbox"></div>
                <span>Saya akan hadir dalam pertemuan orang tua yang dijadwalkan</span>
            </div>
            <div class="checkbox-item">
                <div class="checkbox"></div>
                <span>Saya akan memantau perkembangan akademik dan non-akademik anak</span>
            </div>
            <div class="checkbox-item">
                <div class="checkbox"></div>
                <span>Saya akan memberikan lingkungan yang kondusif untuk belajar di rumah</span>
            </div>
        </div>
    </div>

    <div class="signature-section">
        <p>Dengan ini saya menyatakan bahwa pernyataan di atas adalah benar dan dapat dipertanggungjawabkan.</p>

        <div style="margin-top: 40px;">
            <div class="signature-line"></div>
            <p><strong>_________________________</strong></p>
            <p>Orang Tua/Wali</p>
            <p>Tanggal: _______________</p>
        </div>
    </div>

    <div class="footer">
        <p><strong>Catatan:</strong> Form ini harus ditandatangani dan dikembalikan ke sekolah dalam waktu 7 hari
            setelah diterima.</p>
        <p>Untuk informasi lebih lanjut, hubungi admin sekolah.</p>
    </div>
</body>

</html>
