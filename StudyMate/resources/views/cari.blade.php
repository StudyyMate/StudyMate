@extends('layouts.app')

@section('title', !empty($hideFilters) ? 'Rekomendasi Teman Belajar' : 'Cari Teman Belajar')
@section('main-class', 'cari-main')

@section('content')
  @if(empty($hideFilters))
  <div class="intro">
    <h1 class="page-title pj-xbold">Cari Teman Belajar</h1>
    <p class="page-lead pj-med">Temukan teman belajar yang sesuai dengan kriteriamu.</p>
  </div>

  <form class="filters" id="searchForm" action="{{ route('hasil') }}" method="get">
    <input type="hidden" name="submitted" value="1" />
    <div
      id="searchError"
      class="jd-flash error in-med"
      role="alert"
      style="margin-bottom: 14px; {{ $errors->has('search') ? '' : 'display:none;' }}"
    >
      {{ $errors->first('search') ?: 'Data tidak boleh kosong. Pilih minimal satu kriteria pencarian.' }}
    </div>
    <div class="grid">
      <div class="field">
        <label class="field-label pj-bold" for="nama">Username / Nama <span class="filter-optional">Opsional</span></label>
        <div class="select">
          <span class="lead"><img src="{{ asset('image/186b4.svg') }}" width="15" height="15" alt="" /></span>
          <input id="nama" name="nama" type="text" placeholder="Ketik username atau nama teman..." value="{{ request('nama') }}" style="width:100%;height:100%;border:none;background:transparent;outline:none;padding:0 14px 0 42px;font:inherit;color:inherit" />
        </div>
      </div>

      <div class="field">
        <label class="field-label pj-bold" for="provinsi">Provinsi <span class="filter-optional">Opsional</span></label>
        <div class="select">
          <span class="lead"><img src="{{ asset('image/526d1.svg') }}" width="16" height="16" alt="" /></span>
          <select id="provinsi" name="provinsi">
            <option value="">Pilih provinsi...</option>
          </select>
          <img class="chev" src="{{ asset('image/9ef0f.svg') }}" width="16" height="16" alt="" />
        </div>
      </div>

      <div class="field">
        <label class="field-label pj-bold" for="kota">Lokasi (Kota) <span class="filter-optional">Opsional</span></label>
        <div class="select">
          <span class="lead"><img src="{{ asset('image/526d1.svg') }}" width="16" height="16" alt="" /></span>
          <select id="kota" name="kota" disabled>
            <option value="">Pilih provinsi terlebih dahulu</option>
          </select>
          <img class="chev" src="{{ asset('image/9ef0f.svg') }}" width="16" height="16" alt="" />
        </div>
      </div>

      <div class="field">
        <label class="field-label pj-bold" for="gender">Gender <span class="filter-optional">Opsional</span></label>
        <div class="select">
          <span class="lead"><img src="{{ asset('image/d7d7f.svg') }}" width="16" height="15" alt="" /></span>
          <select id="gender" name="gender">
            <option value="">Pilih Gender</option>
            <option value="Perempuan">Perempuan</option>
            <option value="Laki-laki">Laki-laki</option>
          </select>
          <img class="chev" src="{{ asset('image/9ef0f.svg') }}" width="16" height="16" alt="" />
        </div>
      </div>

      <div class="field">
        <label class="field-label pj-bold" for="prodi">Program Studi <span class="filter-optional">Opsional</span></label>
        <div class="select">
          <span class="lead"><img src="{{ asset('image/f48b8.svg') }}" width="17" height="17" alt="" /></span>
          <select id="prodi" name="prodi">
            <option value="">Pilih Program Studi</option>
            @foreach($filterOptions['prodis'] ?? [] as $prodiOption)
              <option value="{{ $prodiOption }}">{{ $prodiOption }}</option>
            @endforeach
          </select>
          <img class="chev" src="{{ asset('image/9ef0f.svg') }}" width="16" height="16" alt="" />
        </div>
      </div>

      <div class="field">
        <label class="field-label pj-bold" for="bidang">Bidang yang Diminati <span class="filter-optional">Opsional</span></label>
        <div class="select">
          <span class="lead"><img src="{{ asset('image/8b3b9.svg') }}" width="17" height="17" alt="" /></span>
          <select id="bidang" name="bidang">
            <option value="">Pilih bidang yang diminati</option>
            @foreach($filterOptions['interests'] ?? [] as $interestOption)
              <option value="{{ $interestOption }}">{{ $interestOption }}</option>
            @endforeach
          </select>
          <img class="chev" src="{{ asset('image/9ef0f.svg') }}" width="16" height="16" alt="" />
        </div>
      </div>
    </div>

    <div class="search-action">
      <button class="primary pj-bold" type="submit">
        Cari Teman
        <img src="{{ asset('image/66839.svg') }}" width="17" height="17" alt="" />
      </button>
    </div>
  </form>
  @else
  {{-- Section Rekomendasi Teman Belajar (hanya tampil saat membuka "Lihat semua" dari Beranda) --}}
  <div class="intro tight" style="margin-top: 10px;">
    <h1 class="page-title pj-xbold">Rekomendasi Teman Belajar</h1>
    <p class="page-lead pj-med">Disarankan khusus untukmu berdasarkan kesesuaian profil belajar.</p>
  </div>

  @if(isset($recommendations) && $recommendations->count() > 0)
    <ul class="results recommendation-results" id="results" style="margin-top: 16px;">
      @foreach($recommendations as $rec)
        @php
          $recLokasi = is_array($rec->lokasi) ? $rec->lokasi : json_decode($rec->lokasi ?? '[]', true);
          $recKota = $recLokasi['kota'] ?? ($recLokasi['provinsi'] ?? '-');
          $recMinat = $rec->minat_list;
          $fotoUrl = $rec->foto_profil ? asset('storage/' . $rec->foto_profil) : asset('image/avatar-default.svg');
        @endphp
        <li class="card recommendation-card" data-recommendation-index="{{ $loop->index }}">
          <div class="card-top">
            <span class="av-44">
              <img class="cover" style="border-radius: 50%;" src="{{ $fotoUrl }}" alt="{{ $rec->nama }}" onerror="this.onerror=null; this.removeAttribute('src');" />
            </span>
            <div class="card-info">
              <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                <p class="c-name pj-bold">{{ $rec->nama }}</p>
              </div>
              <p class="c-major pj-med">{{ $rec->prodi ?? 'Belum memilih prodi' }}</p>
              <p class="c-meta pj-med">
                <span><img src="{{ asset('image/14c4a.svg') }}" width="11" height="11" alt="" />{{ $recKota }}</span>
                <span><img src="{{ asset('image/30868.svg') }}" width="11" height="11" alt="" />{{ $rec->gender ?? '-' }}</span>
              </p>
            </div>
          </div>
          <div class="card-foot">
            <div class="interests">
              @forelse(array_slice($recMinat, 0, 3) as $m)
                <span class="interest pj-bold">{{ $m }}</span>
              @empty
                <span class="interest pj-med" style="color: #888;">-</span>
              @endforelse
            </div>
            <a class="chat-btn pj-bold" href="{{ route('chat-room', ['partner' => $rec->id_user]) }}">
              <img src="{{ asset('image/de1a9.svg') }}" width="11" height="11" alt="" />Chat
            </a>
          </div>
        </li>
      @endforeach
    </ul>
  @else
    <div style="text-align: center; padding: 32px 16px; background: #ffffff; border-radius: 12px; margin-top: 16px; border: 1px dashed #d1d5db;">
      <p class="pj-med" style="color: #6b7280; margin: 0;">Belum ada rekomendasi teman belajar yang sesuai</p>
    </div>
  @endif
  @endif
@endsection

@push('scripts')
  <script>
    // Placeholder colour for unselected selects


    const searchForm = document.getElementById('searchForm');
    const searchError = document.getElementById('searchError');
    const provinceSelect = document.getElementById('provinsi');
    const citySelect = document.getElementById('kota');
    const filterSelects = ['nama', 'provinsi', 'kota', 'gender', 'prodi', 'bidang']
      .map(function (id) { return document.getElementById(id); })
      .filter(Boolean);

    if (searchForm && searchError) {
      searchForm.addEventListener('submit', function (event) {
        const hasAnyFilter = filterSelects.some(function (el) {
          return !el.disabled && el.value.trim() !== '';
        });

        if (!hasAnyFilter) {
          event.preventDefault();
          searchError.textContent = 'Data tidak boleh kosong. Pilih minimal satu kriteria pencarian.';
          searchError.style.display = 'block';
          searchError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      });

      filterSelects.forEach(function (el) {
        const evt = el.tagName === 'INPUT' ? 'input' : 'change';
        el.addEventListener(evt, function () {
          if (el.value.trim() !== '') {
            searchError.style.display = 'none';
          }
        });
      });
    }

    if (provinceSelect) {
      fetch('/api/wilayah/provinces')
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res || !res.data) return;
          res.data.sort(function (a, b) { return a.name.localeCompare(b.name); });
          res.data.forEach(function (p) {
            const opt = document.createElement('option');
            opt.value = p.name;
            opt.dataset.code = p.code;
            opt.textContent = p.name;
            provinceSelect.appendChild(opt);
          });
        })
        .catch(function (err) {
          console.error('Gagal mengambil data provinsi:', err);
        });
    }

    if (provinceSelect && citySelect) {
      provinceSelect.addEventListener('change', function () {
        const selected = provinceSelect.options[provinceSelect.selectedIndex];
        const code = selected ? selected.dataset.code : null;

        if (!code) {
          citySelect.innerHTML = '<option value="">Pilih provinsi terlebih dahulu</option>';
          citySelect.disabled = true;
          return;
        }

        citySelect.innerHTML = '<option value="">Memuat kota / kabupaten...</option>';
        citySelect.disabled = true;

        fetch('/api/wilayah/regencies/' + code)
          .then(function (r) { return r.json(); })
          .then(function (res) {
            citySelect.innerHTML = '<option value="">Semua Kota / Kabupaten</option>';
            if (res && res.data) {
              res.data.sort(function (a, b) { return a.name.localeCompare(b.name); });
              res.data.forEach(function (k) {
                const opt = document.createElement('option');
                opt.value = k.name;
                opt.textContent = k.name;
                citySelect.appendChild(opt);
              });
            }
            citySelect.disabled = false;
          })
          .catch(function (err) {
            citySelect.innerHTML = '<option value="">Gagal memuat kota</option>';
            console.error('Gagal mengambil kota:', err);
          });
      });
    }
  </script>
@endpush
