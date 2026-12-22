<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>SMART IoT LIGHT CONTROL</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex justify-center p-5">
  <div class="w-full max-w-md flex flex-col gap-4">
    <!-- Header -->
    <div class="bg-slate-800 border border-slate-700 rounded-2xl p-5 text-center">
      <h1 class="text-xl font-bold tracking-wide text-blue-400">SMART IoT LIGHT CONTROL</h1>
      <div class="flex justify-center items-center gap-2 text-sm text-slate-400 mt-2">
        <span id="connDot" class="w-2.5 h-2.5 rounded-full bg-green-500"></span>
        <span id="connText">Menghubungkan ke ESP32...</span>
      </div>
      <div id="clockDisplay" class="text-4xl font-bold tracking-widest mt-3 tabular-nums">--:--:--</div>
      <div class="text-xs text-slate-400 mt-1">Waktu Indonesia Barat (WIB / UTC+7)</div>
    </div>

    <!-- Status & Kontrol -->
    <div class="bg-slate-800 border border-slate-700 rounded-2xl p-5">
      <div class="text-xs uppercase tracking-wider text-slate-400 mb-3">Status &amp; Kontrol Lampu</div>
      <div class="bg-slate-900 border border-slate-700 rounded-xl p-4 text-center mb-4">
        <span id="lampBadge" class="inline-block text-xl font-bold px-5 py-1.5 rounded-full bg-red-500/15 text-red-400 border border-red-500/40">
          MATI
        </span>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <button onclick="setLamp('on')" class="bg-green-500 hover:bg-green-600 active:scale-95 text-white font-semibold py-3.5 rounded-xl transition">ON</button>
        <button onclick="setLamp('off')" class="bg-red-500 hover:bg-red-600 active:scale-95 text-white font-semibold py-3.5 rounded-xl transition">OFF</button>
      </div>
    </div>

    <!-- Mode -->
    <div class="bg-slate-800 border border-slate-700 rounded-2xl p-5">
      <div class="text-xs uppercase tracking-wider text-slate-400 mb-3">Mode Sistem</div>
      <div class="grid grid-cols-2 gap-3">
        <button id="btnAuto" onclick="setMode('auto')" class="bg-slate-700 text-slate-200 border border-slate-600 font-semibold py-3.5 rounded-xl transition">AUTO</button>
        <button id="btnManual" onclick="setMode('manual')" class="bg-slate-700 text-slate-200 border border-slate-600 font-semibold py-3.5 rounded-xl transition">MANUAL</button>
      </div>
    </div>

    <!-- Jadwal -->
    <div class="bg-slate-800 border border-slate-700 rounded-2xl p-5">
      <div class="text-xs uppercase tracking-wider text-slate-400 mb-3">Jadwal Otomatis (WIB)</div>
      <div class="grid grid-cols-2 gap-3 mb-4">
        <div>
          <label for="onTime" class="block text-xs text-slate-400 mb-1.5">Jam Menyala</label>
          <input type="time" id="onTime" value="18:00" class="w-full px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 outline-none focus:border-blue-500">
        </div>
        <div>
          <label for="offTime" class="block text-xs text-slate-400 mb-1.5">Jam Mati</label>
          <input type="time" id="offTime" value="06:00" class="w-full px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-slate-100 outline-none focus:border-blue-500">
        </div>
      </div>
      <button onclick="saveSchedule()" class="w-full bg-blue-500 hover:bg-blue-600 active:scale-95 text-white font-semibold py-3.5 rounded-xl transition">SIMPAN JADWAL</button>
      <div id="toastMsg" class="text-center text-xs min-h-[18px] mt-2"></div>
    </div>
  </div>

  <script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    let scheduleLoaded = false;

    function updateUI(data) {
      document.getElementById('connDot').className = 'w-2.5 h-2.5 rounded-full bg-green-500';
      document.getElementById('connText').textContent = 'ESP32 Terhubung';
      document.getElementById('clockDisplay').textContent = data.time;

      const badge = document.getElementById('lampBadge');
      if (data.lamp) {
        badge.textContent = 'MENYALA';
        badge.className = 'inline-block text-xl font-bold px-5 py-1.5 rounded-full bg-green-500/15 text-green-400 border border-green-500/40';
      } else {
        badge.textContent = 'MATI';
        badge.className = 'inline-block text-xl font-bold px-5 py-1.5 rounded-full bg-red-500/15 text-red-400 border border-red-500/40';
      }

      const activeClass = 'bg-blue-500 text-white border border-blue-400 font-semibold py-3.5 rounded-xl transition';
      const inactiveClass = 'bg-slate-700 text-slate-200 border border-slate-600 font-semibold py-3.5 rounded-xl transition';
      document.getElementById('btnAuto').className = data.mode === 'AUTO' ? activeClass : inactiveClass;
      document.getElementById('btnManual').className = data.mode === 'MANUAL' ? activeClass : inactiveClass;

      if (!scheduleLoaded) {
        document.getElementById('onTime').value = data.onTime;
        document.getElementById('offTime').value = data.offTime;
        scheduleLoaded = true;
      }
    }

    function setOffline() {
      document.getElementById('connDot').className = 'w-2.5 h-2.5 rounded-full bg-red-500';
      document.getElementById('connText').textContent = 'Koneksi Terputus';
    }

    async function fetchStatus() {
      try {
        const res = await fetch('{{ route("lamp.status") }}');
        if (!res.ok) throw new Error();
        updateUI(await res.json());
      } catch {
        setOffline();
      }
    }

    async function postJson(url, payload) {
      const res = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify(payload),
      });
      if (!res.ok) throw new Error();
      return res.json();
    }

    async function setLamp(state) {
      try {
        updateUI(await postJson('{{ route("lamp.toggle") }}', { state }));
      } catch {
        showToast('Gagal mengirim perintah', true);
      }
    }

    async function setMode(set) {
      try {
        updateUI(await postJson('{{ route("lamp.mode") }}', { set }));
      } catch {
        showToast('Gagal mengubah mode', true);
      }
    }

    async function saveSchedule() {
      const on = document.getElementById('onTime').value;
      const off = document.getElementById('offTime').value;
      try {
        scheduleLoaded = false;
        updateUI(await postJson('{{ route("lamp.schedule") }}', { on, off }));
        showToast('Jadwal tersimpan & mode AUTO aktif!', false);
      } catch {
        showToast('Gagal menyimpan jadwal', true);
      }
    }

    function showToast(msg, isError) {
      const el = document.getElementById('toastMsg');
      el.textContent = msg;
      el.className = 'text-center text-xs min-h-[18px] mt-2 ' + (isError ? 'text-red-400' : 'text-green-400');
      setTimeout(() => el.textContent = '', 3000);
    }

    fetchStatus();
    setInterval(fetchStatus, 1000);
  </script>
</body>
</html>