<?php
/**
 * Created by IntelliJ IDEA.
 * User: multazam
 * Date: 07/07/20
 * Time: 17:20
 */

$jenjang = $setting->jenjang;
?>

<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><?= $judul ?></h1>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-default my-shadow mb-4">
                <div class="card-header">
                    <h6 class="card-title"><?= $subjudul ?></h6>
                    <div class="card-tools">
                        <a type="button" href="<?= base_url('cbtsesisiswa?kls=' . $kelas_selected) ?>"
                           class="btn btn-sm btn-default">
                            <i class="fa fa-sync"></i> <span class="d-none d-sm-inline-block ml-1">Reload</span>
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php
                    $kelass = ['0' => 'Pilih kelas'] + $kelas;
                    $ruangs = ['0' => 'Pilih ruang'] + $ruang;
                    $sesis = ['0' => 'Pilih sesi'] + $sesi;
                    ?>
                    <div class="row">
                        <div class="col-12 col-md-3 mb-3">
                            <label>Kelas: </label>
                            <?php
                            echo form_dropdown(
                                'kelas',
                                $kelass,
                                $kelas_selected,
                                'id="dropdown-kelas" class="select2 form-control"'
                            ); ?>
                        </div>
                        <?php if (count($siswas) > 0) : ?>
                            <div class="col-2 mb-2"></div>
                            <div class="col-12 col-md-7 mb-3">
                                <label>Gabungkan siswa <?= $kelass[$kelas_selected] ?> ke ruang dan sesi: </label>
                                <span id="undo" class="float-right badge btn">
                                <i class="fa fa-undo"></i>
                            </span>
                                <div class="row">
                                    <div class="col-6">
                                        <?php
                                        echo form_dropdown(
                                            'g-ruang',
                                            $ruangs,
                                            null,
                                            'id="g-ruang" class="form-control"'
                                        ); ?>
                                    </div>
                                    <div class="col-6">
                                        <?php
                                        echo form_dropdown(
                                            'g-sesi',
                                            $sesis,
                                            null,
                                            'id="g-sesi" class="form-control"'
                                        ); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (count($siswas) > 0) : ?>
                        <div id="atur-by-siswa">
                            <?= form_open('cbtsesisiswa/editsesisiswa', array('id' => 'editsesisiswa')) ?>
                            <div class="table-responsive" id="list-siswa">
                                <table id="sesi-siswa" class="w-100 table table-bordered table-sm">
                                    <tr class="bg-primary">
                                        <th height="50" width="40" class="align-middle text-center">No.</th>
                                        <th class="align-middle text-center">Nama Siswa</th>
                                        <th class="align-middle text-center">Kelas</th>
                                        <th class="align-middle text-center">Ruang</th>
                                        <th class="align-middle text-center">Sesi</th>
                                    </tr>
                                    <?php
                                    $num = 1;
                                    foreach ($siswas as $siswa) :
                                        $ruangId = isset($siswa->id_ruang) && $siswa->id_ruang != null ? $siswa->id_ruang : '0';
                                        $sesiId = isset($siswa->id_sesi) && $siswa->id_sesi != null ? $siswa->id_sesi : '0';
                                        ?>
                                        <tr>
                                            <td class="align-middle text-center p-0"><?= $num ?></td>
                                            <td class="align-middle pl-2 pr-2"><?= $siswa->nama ?></td>
                                            <td class="align-middle text-center"><?= $siswa->nama_kelas ?></td>
                                            <td class="align-middle text-center" data-name="input-ruang">
                                                <?php
                                                echo form_dropdown(
                                                    'ruang-sesi[' . $siswa->id_siswa . '][' . $kelas_selected . '][ruang]',
                                                    $ruangs,
                                                    $ruangId,
                                                    'data-ruangid="' . $siswa->id_siswa . '" class="ruangsiswa form-control form-control-sm"'
                                                ); ?>
                                            </td>
                                            <td class="align-middle text-center" data-name="input-sesi">
                                                <?php
                                                echo form_dropdown(
                                                    'ruang-sesi[' . $siswa->id_siswa . '][' . $kelas_selected . '][sesi]',
                                                    $sesis,
                                                    $sesiId,
                                                    'data-sesiid="' . $siswa->id_siswa . '" class="sesisiswa form-control form-control-sm"'
                                                ); ?>
                                            </td>
                                        </tr>
                                        <?php $num++; endforeach; ?>
                                </table>
                            </div>
                            <div class="float-right">
                                <button type="submit" class="btn btn-sm bg-primary text-white">
                                    <i class="fas fa-save mr-1"></i> Simpan
                                </button>
                            </div>
                            <?= form_close() ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-default-warning align-content-center"
                             role="alert"><?= $kelas_selected == '0' ? 'Pilih kelas' : 'Belum ada data siswa' ?></div>
                    <?php endif; ?>
                </div>
                <div class="overlay d-none" id="loading">
                    <div class="spinner-grow"></div>
                </div>
            </div>

            <?php
            $this->load->library('Exam_schedule_slots');
            $todayWib = Exam_schedule_slots::now()->format('Y-m-d');
            $dailyReady = $this->exam_schedule_slots->dailyOverridesReady();
            $studentOptions = $dailyReady ? $this->exam_schedule_slots->studentOptions($tp_active->id_tp, $smt_active->id_smt) : [];
            $dailyOverrides = $dailyReady ? $this->exam_schedule_slots->dailyOverridesForDate($todayWib, $tp_active->id_tp, $smt_active->id_smt) : [];
            ?>
            <div class="card card-default my-shadow mb-4" id="pindah-sesi-harian">
                <div class="card-header">
                    <h6 class="card-title">Pindah Sesi Harian (Per Siswa)</h6>
                </div>
                <div class="card-body">
                    <?php if (!$dailyReady) : ?>
                        <div class="alert alert-warning mb-0">
                            Jalankan migrasi database untuk mengaktifkan fitur pindah sesi harian per siswa.
                        </div>
                    <?php else : ?>
                        <p class="small text-muted mb-3">
                            Gunakan pengaturan ini untuk memindahkan <b>1 siswa</b> ke sesi lain pada <b>tanggal tertentu saja</b> (misalnya jadwal hari ini). Pada tanggal lain, siswa tetap mengikuti sesi default-nya.
                        </p>
                        <?= form_open('cbtsesisiswa/pindah_sesi_harian', ['id' => 'form-pindah-sesi-harian']) ?>
                        <div class="form-row align-items-end">
                            <div class="col-12 col-md-2 mb-2">
                                <label for="harian-tanggal">Tanggal</label>
                                <input type="date" name="tanggal" id="harian-tanggal" class="form-control form-control-sm" value="<?= html_escape($todayWib) ?>" required>
                            </div>
                            <div class="col-12 col-md-4 mb-2">
                                <label for="harian-siswa">Siswa</label>
                                <select name="id_siswa" id="harian-siswa" class="select2 form-control form-control-sm" required>
                                    <option value="">Pilih siswa</option>
                                    <?php foreach ($studentOptions as $opt) : ?>
                                        <option value="<?= (int) $opt['id_siswa'] ?>">
                                            <?= html_escape($opt['nama'] . ' (' . $opt['nis'] . ') - ' . $opt['nama_kelas'] . (!empty($opt['nama_sesi']) ? ' [' . $opt['nama_sesi'] . ']' : '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-2 mb-2">
                                <label for="harian-sesi">Sesi Tujuan</label>
                                <select name="id_sesi" id="harian-sesi" class="form-control form-control-sm" required>
                                    <option value="">Pilih sesi</option>
                                    <?php foreach ($sesi as $sid => $snama) : ?>
                                        <option value="<?= (int) $sid ?>"><?= html_escape($snama) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-2 mb-2">
                                <label for="harian-alasan">Catatan (opsional)</label>
                                <input type="text" name="alasan" id="harian-alasan" class="form-control form-control-sm" maxlength="255" placeholder="Misal: ikut sesi 1">
                            </div>
                            <div class="col-12 col-md-2 mb-2">
                                <button type="submit" class="btn btn-sm btn-primary btn-block">
                                    <i class="fas fa-exchange-alt mr-1"></i> Pindahkan
                                </button>
                            </div>
                        </div>
                        <?= form_close() ?>

                        <div class="table-responsive mt-3">
                            <table class="table table-bordered table-sm w-100" id="tabel-pindah-sesi-harian">
                                <thead class="bg-light">
                                <tr>
                                    <th width="40" class="text-center">No.</th>
                                    <th>Nama Siswa</th>
                                    <th class="text-center">NIS</th>
                                    <th class="text-center">Kelas</th>
                                    <th class="text-center">Sesi Default</th>
                                    <th class="text-center">Sesi Hari Ini</th>
                                    <th>Catatan</th>
                                    <th width="100" class="text-center">Aksi</th>
                                </tr>
                                </thead>
                                <tbody id="isi-pindah-sesi-harian"></tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    let tp_id = '<?= $tp_active->id_tp ?>';
    let smt_id = '<?= $smt_active->id_smt ?>';
    var kelas_id = '<?=$kelas_selected?>';
    var jsonRuang = [];
    var jsonSesi = [];

    $(document).ready(function () {
        ajaxcsrf();
        var opsiKelas = $('#dropdown-kelas');
        var opsiGruang = $('#g-ruang');
        var opsiGsesi = $('#g-sesi');

        opsiKelas.select2();
        opsiGruang.select2();
        opsiGsesi.select2();
        opsiKelas.on('change', function (e) {
            var id = $(this).val();
            console.log(id);
            if (id != kelas_id) {
                $('#loading').removeClass('d-none');
                window.location.href = base_url + 'cbtsesisiswa?kls=' + id;
            }
        });

        opsiGruang.on('change', function () {
            const $ruangSelect = $('.ruangsiswa');
            if (jsonRuang.length === 0) {
                $ruangSelect.each((i, row) => {
                    let item = {};
                    item ["id"] = $(row).data('ruangid');
                    item ["val"] = $(row).val();
                    jsonRuang.push(item);
                });
            }
            $ruangSelect.val($(this).val());
        });

        opsiGsesi.on('change', function () {
            const $sesiSelect = $('.sesisiswa');
            if (jsonSesi.length === 0) {
                $sesiSelect.each((i, row) => {
                    let item = {};
                    item ["id"] = $(row).data('sesiid');
                    item ["val"] = $(row).val();
                    jsonSesi.push(item);
                });
            }
            $sesiSelect.val($(this).val());
        });

        $('#undo').on('click', function () {
            if (jsonRuang.length > 0) {
                $.each(jsonRuang, function (i, v) {
                    $('select[data-ruangid="' + v.id + '"]').val(v.val);
                });
            }

            if (jsonSesi.length > 0) {
                $.each(jsonSesi, function (i, v) {
                    $('select[data-sesiid="' + v.id + '"]').val(v.val);
                });
            }
        });

        $("#editsesisiswa").on("submit", function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            $('#loading').removeClass('d-none');
            console.log($(this).serialize());

            $.ajax({
                url: base_url + "cbtsesisiswa/editsesisiswa",
                type: "POST",
                data: $(this).serialize(),
                success: function (data) {
                    $('#loading').addClass('d-none');
                    console.log("response:", data);
                    if (data.status) {
                        window.location.href = base_url + 'cbtsesisiswa?kls=' + kelas_id;
                        //showSuccessToast('Data berhasil disimpan')
                    } else {
                        showDangerToast('gagal disimpan')
                    }
                }, error: function (xhr, status, error) {
                    $('#loading').addClass('d-none');
                    console.log("response:", xhr.responseText);
                    showDangerToast('gagal disimpan')
                }
            });
        });

        var initialDailyRows = <?= isset($dailyOverrides) ? json_encode($dailyOverrides, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : '[]' ?>;

        function renderDailyOverrides(rows) {
            var $tbody = $('#isi-pindah-sesi-harian');
            if (!$tbody.length) {
                return;
            }
            $tbody.empty();
            if (!rows || rows.length === 0) {
                $tbody.append($('<tr>').append(
                    $('<td>', {colspan: 8, class: 'text-center text-muted'}).text('Belum ada siswa yang dipindah sesi pada tanggal ini.')
                ));
                return;
            }
            $.each(rows, function (idx, row) {
                var windowText = (row.waktu_mulai && row.waktu_akhir)
                    ? ' (' + String(row.waktu_mulai).slice(0, 5) + ' - ' + String(row.waktu_akhir).slice(0, 5) + ')'
                    : '';
                var $btn = $('<button>', {
                    type: 'button',
                    class: 'btn btn-xs btn-outline-danger btn-hapus-pindah-sesi',
                    'data-siswa': row.id_siswa,
                    'data-tanggal': row.tanggal
                }).text('Batalkan');
                var $tr = $('<tr>').append(
                    $('<td>', {class: 'text-center align-middle'}).text(idx + 1),
                    $('<td>', {class: 'align-middle'}).text(row.nama || ''),
                    $('<td>', {class: 'text-center align-middle'}).text(row.nis || ''),
                    $('<td>', {class: 'text-center align-middle'}).text(row.nama_kelas || ''),
                    $('<td>', {class: 'text-center align-middle'}).text(row.nama_sesi_asal || '-'),
                    $('<td>', {class: 'text-center align-middle'}).append(
                        $('<span>', {class: 'badge badge-info'}).text((row.nama_sesi_tujuan || '') + windowText)
                    ),
                    $('<td>', {class: 'align-middle'}).text(row.alasan || '-'),
                    $('<td>', {class: 'text-center align-middle'}).append($btn)
                );
                $tbody.append($tr);
            });
        }

        if ($('#harian-siswa').length) {
            $('#harian-siswa').select2({width: '100%'});
            renderDailyOverrides(initialDailyRows);

            $('#harian-tanggal').on('change', function () {
                var tanggal = $(this).val();
                $.getJSON(base_url + 'cbtsesisiswa/daftar_pindah_sesi_harian', {tanggal: tanggal}, function (res) {
                    if (res && res.status) {
                        renderDailyOverrides(res.rows || []);
                    }
                });
            });

            $('#form-pindah-sesi-harian').on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: base_url + 'cbtsesisiswa/pindah_sesi_harian',
                    type: 'POST',
                    data: $(this).serialize(),
                    success: function (res) {
                        if (res && res.status) {
                            renderDailyOverrides(res.rows || []);
                            $('#harian-alasan').val('');
                            showSuccessToast(res.message || 'Berhasil disimpan');
                        } else {
                            showDangerToast((res && res.message) ? res.message : 'Gagal menyimpan');
                        }
                    },
                    error: function () {
                        showDangerToast('Gagal menyimpan pindah sesi harian');
                    }
                });
            });

            $(document).on('click', '.btn-hapus-pindah-sesi', function () {
                var siswaId = $(this).data('siswa');
                var tanggal = $(this).data('tanggal');
                $.ajax({
                    url: base_url + 'cbtsesisiswa/hapus_pindah_sesi_harian',
                    type: 'POST',
                    data: {id_siswa: siswaId, tanggal: tanggal},
                    success: function (res) {
                        if (res && res.status) {
                            renderDailyOverrides(res.rows || []);
                            showSuccessToast(res.message || 'Berhasil dibatalkan');
                        } else {
                            showDangerToast((res && res.message) ? res.message : 'Gagal membatalkan');
                        }
                    },
                    error: function () {
                        showDangerToast('Gagal membatalkan pindah sesi harian');
                    }
                });
            });
        }
    });
</script>

