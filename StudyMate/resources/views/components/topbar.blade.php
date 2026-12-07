{{--
  components/topbar.blade.php
  ===========================
  Komponen header utama aplikasi StudyMate:
  Logo brand, tombol & dropdown notifikasi dinamis (langsung dari tabel jadwals), dan tombol pintasan profil.
--}}
@php
  $notifEnabled = $notifEnabled ?? false;
  $notifCount = $notifCount ?? 0;
  $recentNotifications = $recentNotifications ?? [];
@endphp

<header class="topbar">
  <div class="wrap">
    <a class="brand" href="/dashboard" aria-label="Beranda StudyMate">
      <span class="logo">
        <img src="{{ asset('image/e26aa.png') }}" alt="StudyMate" />
      </span>
      <span class="brand-name pj-bold">StudyMate</span>
    </a>

    <div class="top-actions">
      <div class="notif-wrap" id="notifWrap">
        <button
          type="button"
          class="icon-btn"
          id="notifToggleBtn"
          aria-label="Notifikasi"
          aria-expanded="false"
          aria-controls="notifPanel"
        >
          <img src="{{ asset('image/7cf12.svg') }}" width="15" height="18" alt="" />
          <span class="notif-dot" id="notifDot" @if(!($notifEnabled && $notifCount > 0)) hidden @endif></span>
        </button>

        <div class="notif-panel" id="notifPanel" hidden role="region" aria-label="Daftar Notifikasi">
          <div class="notif-panel-head">
            <div class="notif-head-title">
              <span class="pj-bold">Notifikasi</span>
              <span class="notif-badge pj-bold" id="notifCountBadge" @if(!($notifEnabled && $notifCount > 0)) hidden @endif>
                {{ $notifCount }}
              </span>
            </div>
            <a href="{{ route('jadwal') }}" class="notif-read-all pj-semi" style="text-decoration:none">
              Lihat Jadwal
            </a>
          </div>

          <div class="notif-perm-row">
            <div>
              <p class="notif-perm-label pj-semi">Izin Notifikasi</p>
              <p class="notif-perm-sub in-reg">Undangan sesi &amp; pengingat H-1</p>
            </div>
            <label class="notif-switch" aria-label="Aktifkan izin notifikasi">
              <input type="checkbox" id="notifPermToggle" {{ $notifEnabled ? 'checked' : '' }} />
              <span class="notif-slider"></span>
            </label>
          </div>

          <div class="notif-list" id="notifList">
            @if(!$notifEnabled)
              <div class="notif-empty in-reg">
                Izin notifikasi dinonaktifkan. Aktifkan izin di atas untuk menerima notifikasi undangan dan pengingat H-1.
              </div>
            @elseif(empty($recentNotifications))
              <div class="notif-empty in-reg">
                Belum ada notifikasi aktif.
              </div>
            @else
              @foreach($recentNotifications as $notif)
                @php
                  $isReminder = ($notif['type'] ?? '') === 'pengingat_h1';
                  $typeLabel = $isReminder ? 'Pengingat H-1' : 'Undangan';
                @endphp
                <a href="{{ $notif['url'] ?? route('jadwal') }}" class="notif-item unread" style="display:block;text-decoration:none">
                  <div class="notif-item-top">
                    <span class="notif-type-chip {{ $isReminder ? 'reminder' : 'invite' }} pj-bold">{{ $typeLabel }}</span>
                    <span class="notif-time in-reg">{{ $notif['meta'] ?? '' }}</span>
                  </div>
                  <p class="notif-item-title pj-semi">{{ $notif['title'] ?? 'Notifikasi' }}</p>
                  <p class="notif-item-msg in-reg">{{ $notif['message'] ?? '' }}</p>
                </a>
              @endforeach
            @endif
          </div>
        </div>
      </div>

      <a class="icon-btn" href="/profil" aria-label="Profil Pengguna">
        <span class="avatar-btn">
          <img src="{{ asset('image/59e02.svg') }}" width="12" height="12" alt="" />
        </span>
      </a>
    </div>
  </div>
</header>

@pushOnce('scripts')
  <script>
    (function () {
      var wrap = document.getElementById('notifWrap');
      var btn = document.getElementById('notifToggleBtn');
      var panel = document.getElementById('notifPanel');
      var dot = document.getElementById('notifDot');
      var badge = document.getElementById('notifCountBadge');
      var permToggle = document.getElementById('notifPermToggle');
      var listEl = document.getElementById('notifList');
      var csrfMeta = document.querySelector('meta[name="csrf-token"]');
      var csrfToken = csrfMeta ? csrfMeta.content : '';

      if (!wrap || !btn || !panel) return;

      function setBadgeUI(count, enabled) {
        var show = enabled && count > 0;
        if (dot) dot.hidden = !show;
        if (badge) {
          badge.hidden = !show;
          badge.textContent = String(count);
        }
      }

      function escapeHtml(str) {
        return String(str || '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;');
      }

      function renderNotifications(payload) {
        setBadgeUI(payload.count || 0, !!payload.enabled);
        if (!payload.enabled) {
          listEl.innerHTML = '<div class="notif-empty in-reg">Izin notifikasi dinonaktifkan. Aktifkan izin di atas untuk menerima notifikasi undangan dan pengingat H-1.</div>';
          return;
        }
        if (!payload.notifications || payload.notifications.length === 0) {
          listEl.innerHTML = '<div class="notif-empty in-reg">Belum ada notifikasi aktif.</div>';
          return;
        }
        listEl.innerHTML = payload.notifications.map(function (n) {
          var isRem = n.type === 'pengingat_h1';
          var label = isRem ? 'Pengingat H-1' : 'Undangan';
          return '<a href="' + escapeHtml(n.url || '{{ route("jadwal") }}') + '" class="notif-item unread" style="display:block;text-decoration:none">' +
            '<div class="notif-item-top">' +
              '<span class="notif-type-chip ' + (isRem ? 'reminder' : 'invite') + ' pj-bold">' + label + '</span>' +
              '<span class="notif-time in-reg">' + escapeHtml(n.meta || '') + '</span>' +
            '</div>' +
            '<p class="notif-item-title pj-semi">' + escapeHtml(n.title) + '</p>' +
            '<p class="notif-item-msg in-reg">' + escapeHtml(n.message) + '</p>' +
          '</a>';
        }).join('');
      }

      function fetchNotifications() {
        fetch('{{ route("notifications.index") }}', {
          headers: { 'Accept': 'application/json' }
        })
          .then(function (r) { return r.ok ? r.json() : null; })
          .then(function (data) {
            if (data) renderNotifications(data);
          })
          .catch(function () {});
      }

      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var willOpen = panel.hidden;
        panel.hidden = !willOpen;
        btn.setAttribute('aria-expanded', String(willOpen));
        if (willOpen) fetchNotifications();
      });

      document.addEventListener('click', function (e) {
        if (!panel.hidden && !wrap.contains(e.target)) {
          panel.hidden = true;
          btn.setAttribute('aria-expanded', 'false');
        }
      });

      if (permToggle) {
        permToggle.addEventListener('change', function () {
          var enabled = permToggle.checked;
          if (enabled && 'Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission().catch(function () {});
          }
          fetch('{{ route("notifications.toggle") }}', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ notifikasi_aktif: enabled })
          })
            .then(function (r) { return r.json(); })
            .then(function (data) {
              renderNotifications(data);
              if (window.location.pathname === '/jadwal') {
                window.location.reload();
              }
            })
            .catch(function () {
              permToggle.checked = !enabled;
            });
        });
      }
    })();
  </script>
@endPushOnce
