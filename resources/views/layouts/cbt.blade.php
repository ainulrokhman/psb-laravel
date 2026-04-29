<!DOCTYPE html>
<html lang="en">
<!--begin::Head-->

<head>
    <base href="../" />
    <title>TDJ - Penerimaan Santri Baru</title>
    <meta charset="utf-8" />
    <meta name="description"
        content="The most advanced Bootstrap 5 Admin Theme with 40 unique prebuilt layouts on Themeforest trusted by 100,000 beginners and professionals. Multi-demo, Dark Mode, RTL support and complete React, Angular, Vue, Asp.Net Core, Rails, Spring, Blazor, Django, Express.js, Node.js, Flask, Symfony & Laravel versions. Grab your copy now and get life-time updates for free." />
    <meta name="keywords"
        content="metronic, bootstrap, bootstrap 5, angular, VueJs, React, Asp.Net Core, Rails, Spring, Blazor, Django, Express.js, Node.js, Flask, Symfony & Laravel starter kits, admin themes, web design, figma, web development, free templates, free admin themes, bootstrap theme, bootstrap template, bootstrap dashboard, bootstrap dak mode, bootstrap button, bootstrap datepicker, bootstrap timepicker, fullcalendar, datatables, flaticon" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta property="og:locale" content="en_US" />
    <meta property="og:type" content="article" />
    <meta property="og:title" content="DQM - Penerimaan Santri Baru" />
    <meta property="og:url" content="https://keenthemes.com/metronic" />
    <meta property="og:site_name" content="Metronic by Keenthemes" />
    <link rel="canonical" href="https://preview.keenthemes.com/metronic8" />
    <link rel="shortcut icon" href="{{ $appSettings['favicon'] ?? '/assets/media/favicon.ico' }}" />
    <!--begin::Fonts(mandatory for all pages)-->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
    <!--end::Fonts-->
    <!--begin::Vendor Stylesheets(used for this page only)-->
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <link href="assets/plugins/custom/vis-timeline/vis-timeline.bundle.css" rel="stylesheet" type="text/css" />
    <!--end::Vendor Stylesheets-->
    <!--begin::Global Stylesheets Bundle(mandatory for all pages)-->
    <link href="assets/plugins/global/plugins.bundle.css" rel="stylesheet" type="text/css" />
    <link href="assets/css/style.bundle.css" rel="stylesheet" type="text/css" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!--end::Global Stylesheets Bundle-->
    <script>
        // Frame-busting to prevent site from being loaded within a frame without permission (click-jacking) if (window.top != window.self) { window.top.location.replace(window.self.location.href); }
    </script>
</head>
<!--end::Head-->
<!--begin::Body-->

<body>
    <div class="container py-5">
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex flex-row align-items-between">
                        <h3 class="card-title">SOAL NO. <span class="bg-dark px-3 py-1 mx-3 text-light number">1</span>
                        </h3>
                        <h4 class="card-title">
                            <span class="bg-secondary px-3 py-1">SISA WAKTU</span>
                            <span class="bg-success px-3 py-1 text-light">10:10:10</span>
                        </h4>
                    </div>
                    <div class="card-body fs-3">
                        <div class="border border-3 p-3">
                            <div class="border-bottom border-3 pb-3 mb-3 text-justify exam">
                                {{-- question --}}
                            </div>
                            <div class="options">
                                {{-- options --}}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-row justify-content-between mt-3 p-3">
                    <button class="btn btn-sm btn-primary text-uppercase disabled prev">
                        <i class="fas fa-chevron-left me-3"></i> <span>Soal Sebelumnya</span>
                    </button>
                    <button class="btn btn-sm btn-warning text-uppercase ragu">
                        <i class="fa-regular fa-square me-3"></i> <span>ragu-ragu</span>
                    </button>
                    <button class="btn btn-sm btn-primary text-uppercase next">
                        <span>Soal Selanjutnya</span> <i class="fas fa-chevron-right ms-3"></i>
                    </button>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header py-0 m-0 d-flex justify-content-center">
                        <h3 class="card-title text-center">NOMOR SOAL</h3>
                    </div>
                    <div class="card-body fs-3 p-3">
                        <div class="row row-cols-5">
                            @for ($i = 0; $i < count(json_decode($form)); $i++)
                                <div class="col mb-3">
                                    <div class="bg-secondary text-center px-3 py-3 px-3 change-number" role="button"
                                        data-id="{{ $i }}">
                                        {{ $i + 1 }}
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                    <div class="card-footer py-2">
                        <div class="row">
                            <div
                                class="col bg-secondary fw-bold text-uppercase d-flex align-items-center text-center py-3">
                                belum dijawab</div>
                            <div
                                class="col bg-warning fw-bold text-uppercase d-flex align-items-center text-center py-3">
                                ragu-ragu</div>
                            <div
                                class="col bg-success fw-bold text-uppercase d-flex align-items-center text-center py-3">
                                sudah dijawab</div>
                        </div>
                    </div>
                </div>
                <button class="btn btn-sm btn-danger form-control text-uppercase mt-3">ujian selesai</button>
            </div>
        </div>
    </div>

    <div class="modal bg-body fade" tabindex="-1" id="kt_modal_2">
        <div class="modal-dialog modal-fullscreen modal-dialog-scrollable">
            <div class="modal-content shadow-none">
                <div class="modal-header d-flex justify-content-center">
                    <h5 class="modal-title">
                        INFORMASI & PANDUAN UJIAN PSB DQ TP 2024/2025 TINGKAT SMPIT UJIAN Ahad, 03
                        Desember 2023</h5>
                </div>

                <div class="modal-body">
                    <blockquote class="blockquote mb-0 pl-3 pr-3">
                        <h3> <strong class="text-capitalize">Sebelum mengikuti simulasi dan ujian, peserta wajib
                                melengkapi biodata & mengunggah/upload foto profil terbaru (Full Body & Pakaian Rapih)
                            </strong> </h3>

                        <h3><strong class="text-capitalize">A. Simulasi Ujian Akademik : Sabtu, 02 Desember 2023
                            </strong> </h3>
                        <h4>
                            <strong class="text-capitalize">
                                <ol>
                                    <li>Seluruh Peserta ujian di setiap gelombang akan diingatkan perihal jadwal
                                        simulasi dan ujian akademik ke nomor WA masing2 terdaftar pada H-2 ujian.</li>
                                    <li>Simulasi dikhususkan untuk ujian akademik dan dilakukan secara online mulai
                                        pukul 10.00 – 11.30 WIB (peserta sangat disarankan bisa mengikuti simulasi).
                                    </li>
                                    <li>Simulasi ujian akademik (Durasi 15 menit untuk 3 mapel ; MTK, IPA, Bhs. Inggris)
                                    </li>
                                    <li>Simulasi ujian bersama menjadi bahan uji coba / evaluasi peserta dalam
                                        menghadapi ujian Ahad, 03 Desember 2023 sehingga peserta dapat menghindari
                                        berbagai gangguan teknis / non-teknis.</li>
                                    <li>Simulasi ujian bersama hanya dapat dilakukan sekali sesuai jadwal yang tertera
                                        dan tidak dapat diulangi.</li>
                                    <!-- <li>Teknis ujian Al-Quran & Ahad lusa akan disampaikan pada hari H ujian melalui Whatsapp Group Ujian Al-Quran dimana peserta akan diadd group pada Ahad, 03 Desember 2023 mulai pukul 10.00 WIB</li> -->
                                </ol>
                            </strong>
                        </h4>

                        <h3><strong class="text-capitalize">B. Tutorial Simulasi Ujian Akademik </strong> </h3>
                        <h4>
                            <strong class="text-capitalize">
                                <ol>
                                    <li>Login! <a href="https://psb.darulquran.sch.id/auth"
                                            target="_blank">https://psb.darulquran.sch.id/auth</a> dengan memasukan no.
                                        HP terdaftar dan PIN</li>
                                    <li>Lihat pojok kiri atas, lalu klik! &ldquo;Ujian Online&rdquo;</li>
                                    <li>Upload foto sesuai ketentuan pada kolom di pojok kanan atas (PC) atau paling
                                        atas (HP). Tanpa Upload foto simulasi tdk bs dimulai.</li>
                                    <li>Klik tombol warna hijau &ldquo;Simulasi dimulai&rdquo;</li>
                                    <li>Masukan kode token/kombinasi huruf dan angka setiap mapel</li>
                                    <li>Token per maple akan muncul per 5 menit terhitung simulasi dimulai</li>
                                    <li>Simulasi akademik *selesai*</li>
                                    <li>Jika langkah 4 terkendala, silahkan klik refresh (panah melingkar pojok kiri
                                        atas) atau login ulang.</li>
                                </ol>
                            </strong>
                        </h4>
                        <!-- <h3><strong class="text-capitalize">C. Ujian PSB DQ  : Ahad, 03 Desember 2023 </strong> </h3>
                            <h4>
                                <strong class="text-capitalize">
                                    <ol>
                                        <li>Ujian dilakukan secara online mulai pukul 07.30 – 14.00 WIB.</li>
                                        <li>Cara memulai ujian akademik pada Ahad, 03 Desember 2023 sama dengan cara memulai simulasi, namun peserta tidak perlu mengupload foto kembali.</li>
                                    </ol>
                                </strong>
                            </h4> -->

                        <h3><strong class="text-capitalize">C. Tahapan Ujian Seleksi tingkat SMPIT : Ahad, 03 Desember
                                2023 </strong> </h3>
                        <h4 class="pl-3 mb-0"><strong>Cara memulai ujian akademik sama dengan cara memulai simulasi,
                                namun peserta tidak perlu mengupload foto kembali :</strong></h4>
                        <h4 class="pl-3"> <strong class="text-capitalize">- Ujian Akademik dimulai terdiri dari tiga
                                mata pelajaran : </strong> </h4>
                        <h4 class="pl-4">
                            <strong class="text-capitalize">
                                <ol>
                                    <li>Matematika (20 butir soal) = 40 Menit.</li>
                                    <li>IPA (20 butir soal) = 30 Menit.</li>
                                    <li>Bahasa Inggris (20 soal) = 30 Menit.</li>
                                </ol>
                            </strong>
                        </h4>
                        <h4 class="pl-3"> <strong class="text-capitalize">- Peserta tidak diperkenankan mencontek,
                                bekerjasama, membuka buku materi, menggunakan kamus bahasa inggris & kalkulator, serta
                                mencari jawaban di internet</strong> </h4>

                        <h4 class="pl-3 mb-0"><strong class="text-capitalize">- Tes Baca Al-Quran (Tahsin) : </strong>
                        </h4>
                        <h4 class="pl-4"><strong class="text-capitalize">Baca Al-Qur’an dengan tartil, bertajwid,
                                dan melafazhkan huruf sesuai makhraj yang benar.</strong></h4>
                        <h4 class="pl-4">
                            <strong class="text-capitalize">
                                <ol>
                                    <li>Calon santri akan diundang ke dalam grup Whatsapp maksimal pukul 09.30 untuk
                                        persiapan ujian al-quran.</li>
                                    <li>Ujian Alquran dilakukan secara tatap muka (Video Call).</li>
                                    <li>Durasi ujian per peserta 5-15 menit</li>
                                </ol>
                            </strong>
                        </h4>

                        <h4 class="pl-3 mb-0"><strong class="text-capitalize">- Ujian Wawancara</strong></h4>
                        <h4 class="pl-4">
                            <strong class="text-capitalize">
                                <ol>
                                    <li>Calon santri akan diundang ke dalam grup Whatsapp maksimal pukul 09.40 untuk
                                        persiapan ujian wawancara.</li>
                                    <li>Ujian wawancara dilakukan secara tatap muka (Video Call)</li>
                                    <li>Durasi ujian per peserta 5-15 menit</li>
                                </ol>
                            </strong>
                        </h4>

                        <h3><strong class="text-capitalize">D. Timeline Ujian : </strong> </h3>
                        <h4>
                            <strong class="text-capitalize">
                                <ul>
                                    <li>07.30 - 09.10 : ujian Akademik</li>
                                    <li>09.30 - 11.55 : ujian Al Quran</li>
                                    <li>09.40 - 11.55 : ujian Wawancara</li>
                                </ul>
                            </strong>
                        </h4>

                        <h4>
                            <strong class="text-capitalize">
                                Apabila seluruh peserta telah mengikuti ujian akademik, al-quran dan wawancara serta
                                orangtua sudah mengisi form kuisioner-keuangan maka ujian dinyatakan telah selesai.
                                Estimasi waktu ujian Akademik dan ujian Al-Quran selama 3 Jam, sehingga diperkirakan
                                mulai Pukul 10.30 sudah ada peserta yang SELESAI mengikuti tahapan ujian dan
                                diperkirakan Pukul 14.00 WIB seluruh peserta sudah SELESAI mengikuti seluruh tahapan
                                ujian.
                            </strong>
                        </h4>
                        <h3><strong class="text-capitalize">E. layanan Call Center : </strong> </h3>
                        <h4 class="mb-0">
                            <strong class="text-capitalize">
                                <ul>
                                    <li>081288829847</li>
                                    <li>082125466187</li>
                                    <li>085173077975</li>
                                </ul>
                            </strong>
                        </h4>
                        <h4 class="text-capitalize">Layanan call center dibuka ketika simulasi & ujian berlangsung.
                        </h4>

                        <footer class="blockquote-footer mt-4">
                            <small>Panitia PSB DQ 2025/2026 <cite title="Source Title">Ujian Online</cite></small>
                        </footer>
                    </blockquote>
                </div>

                <div class="modal-footer d-flex justify-content-center">
                    <button class="btn btn-success text-uppercase" data-bs-dismiss="modal" aria-label="Close">
                        Mulai Kerjakan
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script>
        var hostUrl = "assets/";
    </script>
    <!--begin::Global Javascript Bundle(mandatory for all pages)-->
    <script src="assets/plugins/global/plugins.bundle.js"></script>
    <script src="assets/js/scripts.bundle.js"></script>
    <!--end::Global Javascript Bundle-->
    <!--begin::Custom Javascript(used for this page only)-->
    <script src="assets/js/widgets.bundle.js"></script>
    <script src="assets/js/custom/widgets.js"></script>
    <script>
        $(window).on('load', function() {
            $('#kt_modal_2').modal('show');
        });
        let currentNumber = 0;
        const exams = {!! $form !!}
        let answers = {};

        changeExamp(exams[currentNumber])

        $('.prev').on('click', function() {
            currentNumber--
            changeExamp(exams[currentNumber])
        })

        $('.next').on('click', function() {
            currentNumber++
            changeExamp(exams[currentNumber])
        })

        $('.ragu').on('click', function() {
            let answered = answers[currentNumber]
            if (answered) {
                answers[currentNumber]['ragu'] = !answers[currentNumber]['ragu']
            } else {
                answers[currentNumber] = {
                    'value': null,
                    'ragu': true
                }
            }

            changeExamp(exams[currentNumber])
        })

        $('.change-number').on('click', function() {
            currentNumber = $(this).data('id')
            changeExamp(exams[currentNumber])
        })

        $(document).on('click', '.form-check-input', function() {
            let answer = $(this).data('id')
            answers[currentNumber] = {
                'value': answer,
                'ragu': false
            }
            changeExamp(exams[currentNumber])
        })

        function changeExamp(exam) {
            let options = '';
            let number = currentNumber + 1
            let answer = answers[currentNumber] ? answers[currentNumber]['value'] : null
            let ragu = answers[currentNumber] ? answers[currentNumber]['ragu'] : false

            exam.form_option.forEach(item => {
                let checked = answer == item.id ? "checked" : ""
                options += `<div class="form-check mb-3">
                                    <input class="form-check-input" type="radio" name="flexRadioDefault"
                                        id="${item.id}" data-id="${item.id}" ${checked}>
                                    <label class="form-check-label" for="${item.id}">
                                        ${item.option}
                                    </label>
                                </div>`
            });

            if (currentNumber == 0) {
                $('.prev').addClass('disabled')
                $('.next').removeClass('disabled')
            } else if (currentNumber == exams.length - 1) {
                $('.next').addClass('disabled')
                $('.prev').removeClass('disabled')
            } else {
                $('.prev').removeClass('disabled')
                $('.next').removeClass('disabled')
            }

            const btnRagu = $('.ragu').children('i')
            const btnNumber = $(`.change-number[data-id="${currentNumber}"]`)
            if (ragu) {
                btnRagu.removeClass('fa-square')
                btnRagu.addClass('fa-square-check')
                btnNumber.addClass('bg-warning')
            } else if (answer) {
                btnNumber.removeClass('bg-warning')
                btnNumber.addClass('bg-success')
                btnRagu.addClass('fa-square')
                btnRagu.removeClass('fa-square-check')
            } else {
                btnRagu.addClass('fa-square')
                btnRagu.removeClass('fa-square-check')
                btnNumber.removeClass('bg-warning')
            }

            $('.number').html(number)
            $('.options').html(options)
            $('.exam').html(exam.question)
            console.log(answers);
        }
    </script>
</body>
<!--end::Body-->

</html>
