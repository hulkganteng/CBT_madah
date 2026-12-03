<?php if (!$this->exam_schedule_slots->ready()) : ?>
    <p class="text-muted">Jalankan migrasi untuk mengatur jadwal per sesi dan kelompok peserta.</p>
    <?php return; ?>
<?php endif; ?>
<?php
$slotOptions = $this->exam_schedule_slots->options($jadwal->id_tp ?? $tp_active->id_tp, $jadwal->id_smt ?? $smt_active->id_smt);
$savedSlots = $this->exam_schedule_slots->forSchedule($jadwal->id_jadwal);
?>
<fieldset class="border rounded p-3 mb-3">
    <legend class="w-auto px-2 h6">Pengaturan Sesi Ujian</legend>
    <p class="small text-muted mb-2">Gunakan Pindah Sesi Harian untuk memindahkan kelompok pada satu tanggal. Pada tanggal lain, siswa tetap mengikuti sesi default jika tidak ada pengaturan pindah sesi lain.</p>
    <input type="hidden" name="slots_json" id="slots-json" disabled>
    <div id="jadwal-slots"></div>
    <div class="d-flex flex-wrap">
        <button type="button" class="btn btn-sm btn-primary mr-2 mb-1" id="tambah-pindah-sesi"><i class="fas fa-exchange-alt mr-1" aria-hidden="true"></i>Pindah Sesi Harian</button>
        <button type="button" class="btn btn-sm btn-outline-secondary mb-1" id="tambah-slot"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Jadwal per Sesi</button>
    </div>
</fieldset>
<template id="slot-template">
    <fieldset class="border rounded p-3 mb-3 exam-slot">
        <legend class="w-auto px-2 h6 slot-title"></legend>
        <div class="form-row">
            <label class="col-lg-3 col-sm-6">Tanggal berlaku
                <input type="date" data-slot="tanggal" class="form-control form-control-sm" required>
            </label>
            <label class="col-lg-3 col-sm-6">Jenis kelompok
                <select data-slot="jenis_sasaran" class="form-control form-control-sm" required>
                    <?php foreach (Exam_schedule_slots::GROUPS as $value => $label) : ?>
                        <option value="<?= html_escape($value) ?>"><?= html_escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="col-lg-3 col-sm-6"><span class="slot-group-label">Kelompok</span>
                <select data-slot="sasaran" class="form-control form-control-sm" required></select>
            </label>
            <label class="col-lg-3 col-sm-6"><span class="slot-session-label">Sesi</span>
                <select data-slot="id_sesi" class="form-control form-control-sm" required>
                    <option value="">Pilih sesi</option>
                    <?php foreach ($slotOptions['sesi'] as $option) : ?>
                        <option value="<?= (int) $option['id'] ?>"><?= html_escape($option['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <p class="small text-primary mb-2 slot-preview" aria-live="polite" hidden></p>
        <div class="form-row">
            <label class="col-lg-3 col-sm-6">Jam buka (WIB)
                <input type="time" data-slot="jam_buka" class="form-control form-control-sm" required>
            </label>
            <label class="col-lg-3 col-sm-6">Urutan mapel
                <input type="number" data-slot="urutan" min="1" max="65535" class="form-control form-control-sm" required>
            </label>
            <label class="col-lg-6">Cara menetapkan sesi
                <select data-slot="ubah_sesi" class="form-control form-control-sm">
                    <option value="0">Jadwal per sesi</option>
                    <option value="1">Pindah sesi pada tanggal ini</option>
                </select>
            </label>
        </div>
        <div class="d-flex flex-wrap align-items-center">
            <label class="mb-1 mr-3"><input type="checkbox" data-slot="wajib_mapel_pertama"> Wajib menyelesaikan mapel pertama <small class="text-muted">(mulai urutan 2)</small></label>
            <button type="button" class="btn btn-sm btn-outline-danger ml-auto remove-slot">Hapus pengaturan</button>
        </div>
    </fieldset>
</template>
<script>
(function () {
    const options = <?= json_encode($slotOptions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const saved = <?= json_encode($savedSlots, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const wrapper = document.getElementById('jadwal-slots');
    const payload = document.getElementById('slots-json');
    const template = document.getElementById('slot-template');
    const startDate = document.getElementById('tgl-mulai');
    const addSchedule = document.getElementById('tambah-slot');
    const addOverride = document.getElementById('tambah-pindah-sesi');
    const dateLabels = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC'
    });

    function addSlot(values, focusDate = false) {
        const row = template.content.firstElementChild.cloneNode(true);
        const date = row.querySelector('[data-slot="tanggal"]');
        const group = row.querySelector('[data-slot="jenis_sasaran"]');
        const target = row.querySelector('[data-slot="sasaran"]');
        const session = row.querySelector('[data-slot="id_sesi"]');
        const mode = row.querySelector('[data-slot="ubah_sesi"]');
        const title = row.querySelector('.slot-title');
        const preview = row.querySelector('.slot-preview');
        const order = row.querySelector('[data-slot="urutan"]');
        const prerequisite = row.querySelector('[data-slot="wajib_mapel_pertama"]');

        function showTargets(selected) {
            const groupLabel = group.selectedOptions[0].textContent;
            row.querySelector('.slot-group-label').textContent = groupLabel;
            target.replaceChildren(new Option('Pilih ' + groupLabel, ''));
            options[group.value].forEach(option => target.add(new Option(option.nama, option.id)));
            target.value = selected || '';
        }

        function updatePreview() {
            const movesGroup = mode.value === '1';
            title.textContent = movesGroup ? 'Pindah Sesi Harian' : 'Jadwal per Sesi';
            row.querySelector('.slot-session-label').textContent = movesGroup ? 'Sesi tujuan' : 'Sesi';
            preview.hidden = !(movesGroup && date.valueAsDate && target.value && session.value);
            preview.textContent = '';
            if (!preview.hidden) {
                const groupName = group.selectedOptions[0].textContent;
                const targetName = target.selectedOptions[0].textContent;
                const sessionName = session.selectedOptions[0].textContent;
                preview.textContent = `${groupName} ${targetName} mengikuti ${sessionName} pada ${dateLabels.format(date.valueAsDate)}.`;
            }
        }

        function updatePrerequisite() {
            prerequisite.disabled = order.valueAsNumber < 2 || !order.value;
            if (prerequisite.disabled) {
                prerequisite.checked = false;
            }
        }

        Object.keys(values).forEach(key => {
            const input = row.querySelector('[data-slot="' + key + '"]');
            if (input && input.type === 'checkbox') {
                input.checked = Number(values[key]) === 1;
            } else if (input) {
                input.value = key === 'jam_buka' ? values[key].slice(0, 5) : values[key];
            }
        });
        showTargets(values.sasaran);
        updatePreview();
        updatePrerequisite();
        group.addEventListener('change', () => showTargets(''));
        row.addEventListener('change', updatePreview);
        order.addEventListener('input', updatePrerequisite);
        row.querySelector('.remove-slot').addEventListener('click', () => {
            const returnFocus = mode.value === '1' ? addOverride : addSchedule;
            row.remove();
            returnFocus.focus();
        });
        wrapper.appendChild(row);
        if (focusDate) {
            date.focus();
        }
    }

    saved.forEach(values => addSlot(values));
    addSchedule.addEventListener('click', () => addSlot({tanggal: startDate.value, urutan: 1, ubah_sesi: 0}, true));
    addOverride.addEventListener('click', () => addSlot({tanggal: startDate.value, urutan: 1, ubah_sesi: 1}, true));
    document.getElementById('create').addEventListener('submit', () => {
        payload.value = JSON.stringify(Array.from(wrapper.children, row => {
            const slot = {};
            row.querySelectorAll('[data-slot]').forEach(input => {
                slot[input.dataset.slot] = input.type === 'checkbox' ? Number(input.checked) : input.value;
            });
            return slot;
        }));
        payload.disabled = false;
    }, true);
})();
</script>
