@extends('layouts.admin')
@section('title', 'Hasil Kuis: ' . $quiz->title)
@section('page-title', 'Hasil & Leaderboard Mahasiswa')
@section('page-description', 'Pantau nilai mahasiswa, akurasi pengerjaan, dan catatan anti-cheat tab switch')

@section('content')
<div x-data="resultsManager()" class="space-y-6">

    {{-- Top Header & Navigation --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-30">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.quizzes.index') }}"
               class="p-2 rounded-xl bg-[#0F1713] border border-[#1A2820] text-gray-400 hover:text-emerald-400 hover:border-emerald-500/40 transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-lg font-bold text-white">{{ $quiz->title }}</h3>
                    <span class="px-2 py-0.5 rounded-md bg-[#142019] border border-[#1E3327] text-emerald-400 font-mono text-xs font-bold">{{ $quiz->access_code }}</span>
                </div>
                <p class="text-xs text-gray-400 mt-0.5">
                    Total {{ $totalParticipants }} sesi selesai &bull; Durasi rata-rata {{ gmdate('i\m s\s', (int)$avgDuration) }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('admin.quizzes.monitor', $quiz) }}"
               class="px-4 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-500/15 dark:hover:bg-emerald-500/25 border border-emerald-300 dark:border-emerald-500/30 text-emerald-800 dark:text-emerald-300 hover:text-emerald-900 dark:hover:text-white text-sm font-semibold transition-all flex items-center gap-2 shadow-xs dark:shadow-lg dark:shadow-emerald-500/10">
                <span class="w-2 h-2 rounded-full bg-emerald-600 dark:bg-emerald-400 animate-pulse"></span>
                Live Monitor Ujian
            </a>

            <a href="{{ route('admin.quizzes.questions', $quiz) }}"
               class="px-4 py-2.5 rounded-xl bg-white dark:bg-[#0F1713] border border-gray-300 dark:border-[#1A2820] hover:border-emerald-500/40 text-gray-700 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-emerald-400 text-sm font-semibold shadow-sm transition-all flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Bank Soal
            </a>

            @if($allParticipantsCount > 0)
                @if($quiz->hasClasses())
                    {{-- Dropdown Export CSV per Kelas --}}
                    <div class="relative inline-block text-left" x-data="{ open: false }">
                        <button @click="open = !open" @click.away="open = false" type="button"
                                class="px-4 py-2.5 rounded-xl bg-teal-50 hover:bg-teal-100 dark:bg-teal-500/15 dark:hover:bg-teal-500/25 border border-teal-200 dark:border-teal-500/30 text-teal-700 dark:text-teal-300 text-sm font-semibold shadow-sm transition-all flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Export CSV</span>
                            <svg class="w-3.5 h-3.5 ml-0.5 text-teal-600 dark:text-teal-400 transition-transform duration-200" :class="{'rotate-180': open}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="transform opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="transform opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="transform opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="transform opacity-0 scale-95 -translate-y-1"
                             class="absolute right-0 mt-2 w-60 min-w-[220px] rounded-2xl shadow-xl shadow-gray-200/60 dark:shadow-[0_20px_30px_-10px_rgba(0,0,0,0.8),0_0_15px_rgba(16,185,129,0.08)] py-2 z-50 border border-gray-200/90 dark:border-emerald-500/25 bg-white/95 dark:bg-[#0F1713] backdrop-blur-md">
                            @php $sessionQuery = ($selectedSession !== 'all' && $selectedSession !== '') ? ['session' => $selectedSession] : []; @endphp
                            <a href="{{ route('admin.quizzes.export-csv', array_merge(['quiz' => $quiz], $sessionQuery)) }}"
                               class="flex items-center justify-between gap-4 px-4 py-2 text-xs text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 font-semibold transition-colors"
                               style="gap:1rem;">
                                <span>Semua Kelas</span>
                                <span class="text-[11px] font-mono font-bold {{ $totalParticipants > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400 dark:text-gray-600' }} ml-auto pl-2">{{ $totalParticipants }}</span>
                            </a>
                            <div class="border-t border-gray-100 dark:border-[#1A2820] my-1.5"></div>
                            @foreach($classes as $cls)
                                @php
                                    $cQuery = $quiz->attempts()->whereNotNull('completed_at')->where('kelas', $cls);
                                    if ($selectedSession !== 'all' && $selectedSession !== '') {
                                        $cTargetSess = $selectedSession === 'current' ? $currentSession : max(1, (int) $selectedSession);
                                        $cQuery->where('session_number', $cTargetSess);
                                    }
                                    $cCount = $cQuery->count();
                                @endphp
                                <a href="{{ route('admin.quizzes.export-csv', array_merge(['quiz' => $quiz, 'kelas' => $cls], $sessionQuery)) }}"
                                   class="flex items-center justify-between gap-4 px-4 py-2 text-xs text-gray-700 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-emerald-300 hover:bg-emerald-50/70 dark:hover:bg-emerald-500/10 transition-colors"
                                   style="gap:1rem;">
                                    <span>Kelas {{ $cls }}</span>
                                    <span class="text-[11px] font-mono font-bold {{ $cCount > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400 dark:text-gray-600' }} ml-auto pl-2">{{ $cCount }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ route('admin.quizzes.export-csv', ($selectedSession !== 'all' && $selectedSession !== '') ? [$quiz, 'session' => $selectedSession] : $quiz) }}"
                       class="px-4 py-2.5 rounded-xl bg-teal-50 hover:bg-teal-100 dark:bg-teal-500/15 dark:hover:bg-teal-500/25 border border-teal-200 dark:border-teal-500/30 text-teal-700 dark:text-teal-300 text-sm font-semibold shadow-sm transition-all flex items-center gap-2">
                        <svg class="w-4 h-4 fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Export CSV
                    </a>
                @endif

                <form method="POST" action="{{ route('admin.quizzes.reset-attempts', $quiz) }}"
                      onsubmit="confirmAction(event, 'Reset SEMUA riwayat pengerjaan mahasiswa untuk kuis ini? Tindakan ini tidak dapat dibatalkan.', 'Ya, Reset Semua', true)">
                    @csrf @method('DELETE')
                    <button type="submit"
                            class="px-4 py-2.5 rounded-xl bg-red-500/10 hover:bg-red-500/20 border border-red-500/30 text-red-400 text-sm font-semibold transition-all flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        Reset Data
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Stats KPI Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        {{-- Total Peserta --}}
        <div class="bg-[#0F1713] border border-[#1A2820] rounded-2xl p-4">
            <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Peserta Selesai</span>
            <span class="text-2xl font-bold text-white mt-1 block">{{ $totalParticipants }}</span>
        </div>

        {{-- Skor Tertinggi --}}
        <div class="bg-[#0F1713] border border-[#1A2820] rounded-2xl p-4">
            <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Nilai Tertinggi</span>
            <span class="text-2xl font-bold text-emerald-400 mt-1 block">{{ number_format($highestScore, 1) }}</span>
        </div>

        {{-- Rata-Rata Nilai --}}
        <div class="bg-[#0F1713] border border-[#1A2820] rounded-2xl p-4">
            <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Rata-Rata Nilai</span>
            <span class="text-2xl font-bold text-amber-400 mt-1 block">{{ number_format($avgScore, 1) }}</span>
        </div>

        {{-- Skor Terendah --}}
        <div class="bg-[#0F1713] border border-[#1A2820] rounded-2xl p-4">
            <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Nilai Terendah</span>
            <span class="text-2xl font-bold text-rose-400 mt-1 block">{{ number_format($lowestScore, 1) }}</span>
        </div>
    </div>

    {{-- ─── Analisis Kesulitan Butir Soal (Statistik Soal Tersulit vs Termudah) ─── --}}
    @if($totalParticipants > 0 && $questionStats->isNotEmpty())
    <div x-data="{ openTable: false }" class="bg-[#0F1713] border border-[#1A2820] rounded-2xl p-4 sm:p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#1A2820]">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white">Analisis Tingkat Kesulitan Butir Soal</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Statistik pedagogis daya serap materi mahasiswa per butir soal</p>
                </div>
            </div>

            <button type="button" @click="openTable = !openTable"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#142019] hover:bg-[#1A2820] text-emerald-400 border border-emerald-500/30 transition-colors cursor-pointer self-start sm:self-auto">
                <span x-text="openTable ? 'Tutup Detail Butir' : 'Lihat Semua Butir Soal'"></span>
                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{'rotate-180': openTable}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
        </div>

        {{-- Highlight Card Soal Tersulit vs Termudah --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 mt-4">
            {{-- Soal Tersulit --}}
            <div class="p-3.5 rounded-xl bg-rose-950/15 border border-rose-500/25 flex items-start gap-3">
                <div class="w-7 h-7 rounded-lg bg-rose-500/20 text-rose-400 flex items-center justify-center font-bold text-xs flex-shrink-0">
                    ⚠️
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-rose-300">Soal Paling Menantang (Tersulit)</span>
                        @if($hardestQuestion)
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30">
                                Akurasi: {{ $hardestQuestion['accuracy_percent'] }}%
                            </span>
                        @endif
                    </div>
                    @if($hardestQuestion)
                        <p class="text-xs font-semibold text-gray-200 mt-1 truncate">
                            No. {{ $hardestQuestion['order_num'] }}: {{ $hardestQuestion['question_text'] }}
                        </p>
                        <p class="text-[11px] text-gray-400 mt-0.5">
                            {{ $hardestQuestion['wrong_count'] }} dari {{ $hardestQuestion['total_answers'] }} peserta kuis menjawab salah atau belum dijawab.
                        </p>
                    @else
                        <p class="text-xs text-gray-500 mt-1">Belum cukup data pengerjaan.</p>
                    @endif
                </div>
            </div>

            {{-- Soal Termudah --}}
            <div class="p-3.5 rounded-xl bg-emerald-950/15 border border-emerald-500/25 flex items-start gap-3">
                <div class="w-7 h-7 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-xs flex-shrink-0">
                    🎯
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-emerald-300">Soal Paling Dipahami (Termudah)</span>
                        @if($easiestQuestion)
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                Akurasi: {{ $easiestQuestion['accuracy_percent'] }}%
                            </span>
                        @endif
                    </div>
                    @if($easiestQuestion)
                        <p class="text-xs font-semibold text-gray-200 mt-1 truncate">
                            No. {{ $easiestQuestion['order_num'] }}: {{ $easiestQuestion['question_text'] }}
                        </p>
                        <p class="text-[11px] text-gray-400 mt-0.5">
                            {{ $easiestQuestion['correct_count'] }} dari {{ $easiestQuestion['total_answers'] }} peserta kuis menjawab benar.
                        </p>
                    @else
                        <p class="text-xs text-gray-500 mt-1">Belum cukup data pengerjaan.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Tabel Rincian Seluruh Butir Soal --}}
        <div x-show="openTable" x-cloak class="mt-4 pt-3 border-t border-[#1A2820] overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-gray-400 uppercase tracking-wider text-[10px] border-b border-[#1A2820]">
                        <th class="py-2.5 px-3">No</th>
                        <th class="py-2.5 px-3">Teks Soal</th>
                        <th class="py-2.5 px-3">Tipe</th>
                        <th class="py-2.5 px-3 text-center">Percobaan</th>
                        <th class="py-2.5 px-3 text-center">Benar / Salah</th>
                        <th class="py-2.5 px-3">Tingkat Akurasi</th>
                        <th class="py-2.5 px-3 text-center">Tingkat Kesulitan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1A2820]/60">
                    @foreach($questionStats as $q)
                        <tr class="hover:bg-[#142019]/40 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-gray-300">#{{ $q['order_num'] }}</td>
                            <td class="py-2.5 px-3 max-w-xs sm:max-w-md truncate text-gray-200" title="{{ $q['question_text'] }}">
                                {{ $q['question_text'] }}
                            </td>
                            <td class="py-2.5 px-3 text-gray-400 capitalize">
                                {{ str_replace('_', ' ', $q['question_type']) }}
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono text-gray-300">
                                {{ $q['total_answers'] }}
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono">
                                <span class="text-emerald-400 font-bold">{{ $q['correct_count'] }}</span>
                                <span class="text-gray-600">/</span>
                                <span class="text-rose-400 font-bold">{{ $q['wrong_count'] }}</span>
                            </td>
                            <td class="py-2.5 px-3 w-40">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 bg-gray-800/80 rounded-full h-1.5 overflow-hidden">
                                        <div class="h-1.5 rounded-full {{ $q['accuracy_percent'] >= 70 ? 'bg-emerald-500' : ($q['accuracy_percent'] >= 40 ? 'bg-amber-500' : 'bg-rose-500') }}"
                                             style="width: {{ $q['accuracy_percent'] }}%"></div>
                                    </div>
                                    <span class="font-mono text-[11px] font-bold text-gray-200 w-8 text-right">{{ $q['accuracy_percent'] }}%</span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                @if($q['difficulty_color'] === 'emerald')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                        {{ $q['difficulty'] }}
                                    </span>
                                @elseif($q['difficulty_color'] === 'amber')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                        {{ $q['difficulty'] }}
                                    </span>
                                @elseif($q['difficulty_color'] === 'rose')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                                        {{ $q['difficulty'] }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-gray-700/20 text-gray-400 border border-gray-600/30">
                                        {{ $q['difficulty'] }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Filter Search --}}
    <div class="bg-[#0F1713] border border-[#1A2820] rounded-2xl p-4">
        <form method="GET" action="{{ route('admin.quizzes.results', $quiz) }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 w-full flex-1">
                <div class="relative w-full sm:w-auto sm:flex-1 sm:min-w-[220px] sm:max-w-md">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Cari NIM atau Nama Mahasiswa..."
                           class="w-full pl-9 pr-3 py-2 bg-[#090D0B] border border-[#1A2820] focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-xl text-sm text-gray-200 placeholder-gray-500">
                </div>

                {{-- Filter Sesi --}}
                <div class="relative flex-shrink-0">
                    <select name="session" onchange="this.form.submit()"
                            class="cyber-select text-xs pl-3.5 pr-10 py-2 cursor-pointer">
                        <option value="all" {{ $selectedSession === 'all' || !$selectedSession ? 'selected' : '' }}>Semua Sesi ({{ $allParticipantsCount }})</option>
                        @foreach($sessions as $sess)
                            <option value="{{ $sess['number'] }}" {{ (string) $selectedSession === (string) $sess['number'] ? 'selected' : '' }}>
                                Sesi {{ $sess['number'] }} ({{ $sess['count'] }} Peserta){{ $sess['number'] === $currentSession ? ' • Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if(count($classes) > 0)
                    <div class="relative flex-shrink-0">
                        <select name="kelas" onchange="this.form.submit()"
                                class="cyber-select text-xs pl-3.5 pr-10 py-2 cursor-pointer">
                            <option value="all" {{ request('kelas') === 'all' || !request('kelas') ? 'selected' : '' }}>Semua Kelas ({{ $totalParticipants }})</option>
                            @foreach($classes as $cls)
                                @php
                                    $clsQuery = $quiz->attempts()->whereNotNull('completed_at')->where('kelas', $cls);
                                    if ($selectedSession !== 'all' && $selectedSession !== '') {
                                        $clsTargetSess = $selectedSession === 'current' ? $currentSession : max(1, (int) $selectedSession);
                                        $clsQuery->where('session_number', $clsTargetSess);
                                    }
                                    $clsCount = $clsQuery->count();
                                @endphp
                                <option value="{{ $cls }}" {{ request('kelas') === $cls ? 'selected' : '' }}>Kelas {{ $cls }} ({{ $clsCount }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <button type="submit"
                        class="px-4 py-2 bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-400 rounded-xl text-sm font-semibold transition-colors cursor-pointer">
                    Cari
                </button>

                @if(request('search') || (request('kelas') && request('kelas') !== 'all') || (request('session') && request('session') !== 'all'))
                    <a href="{{ route('admin.quizzes.results', $quiz) }}" class="text-xs text-gray-400 hover:text-emerald-400 transition-colors">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Results Table --}}
    <div class="bg-[#0F1713] border border-[#1A2820] rounded-2xl overflow-hidden">
        @if($attempts->isEmpty())
            <div class="py-16 text-center text-gray-500">
                <div class="w-12 h-12 mx-auto mb-3 rounded-xl bg-gray-800/40 flex items-center justify-center text-gray-500">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <p class="text-sm font-medium text-gray-400">Belum ada riwayat pengerjaan mahasiswa untuk kuis ini.</p>
                <p class="text-xs text-gray-500 mt-1">Bagikan kode akses <strong>{{ $quiz->access_code }}</strong> atau link kuis kepada mahasiswa.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left min-w-[760px]">
                    <thead class="border-b border-[#1A2820] text-xs text-gray-400 uppercase tracking-wider bg-[#090D0B]">
                        <tr>
                            <th class="px-5 py-3.5 text-center">Rank</th>
                            <th class="px-5 py-3.5">Mahasiswa</th>
                            @if($quiz->hasClasses())
                                <th class="px-4 py-3.5 text-center">Kelas</th>
                            @endif
                            <th class="px-5 py-3.5 text-center">Nilai (0-100)</th>
                            <th class="px-5 py-3.5 text-center">Akurasi</th>
                            <th class="px-5 py-3.5 text-center">Durasi</th>
                            <th class="px-5 py-3.5 text-center">Anti-Cheat Tab</th>
                            <th class="px-5 py-3.5 text-center">Waktu Selesai</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1A2820]">
                        @php
                            $startRank = ($attempts->currentPage() - 1) * $attempts->perPage() + 1;
                        @endphp
                        @foreach($attempts as $idx => $att)
                            @php
                                $rank = $startRank + $idx;
                            @endphp
                            <tr class="hover:bg-[#131E17] transition-colors">
                                {{-- Rank --}}
                                <td class="px-5 py-4 text-center">
                                    @if($rank === 1)
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-500/20 text-amber-300 font-bold text-xs border border-amber-500/40">🥇 1</span>
                                    @elseif($rank === 2)
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-400/20 text-gray-200 font-bold text-xs border border-gray-400/40">🥈 2</span>
                                    @elseif($rank === 3)
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-700/20 text-amber-500 font-bold text-xs border border-amber-700/40">🥉 3</span>
                                    @else
                                        <span class="font-mono text-gray-400 font-semibold text-xs">#{{ $rank }}</span>
                                    @endif
                                </td>

                                {{-- Student --}}
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-white">{{ $att->student_name }}</div>
                                    <div class="text-xs font-mono text-gray-400">{{ $att->nim }}</div>
                                </td>

                                @if($quiz->hasClasses())
                                    <td class="px-4 py-4 text-center text-xs">
                                        @if($att->kelas)
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold inline-block"
                                                  style="background:rgba(16,185,129,.12);color:#34D399;border:1px solid rgba(16,185,129,.25);">
                                                {{ preg_replace('/^kelas\s+/i', '', trim($att->kelas)) }}
                                            </span>
                                        @else
                                            <span class="text-gray-500 font-mono text-xs">-</span>
                                        @endif
                                    </td>
                                @endif

                                {{-- Score --}}
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-block px-3 py-1 rounded-xl font-bold text-sm {{ $att->score >= 80 ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : ($att->score >= 60 ? 'bg-amber-500/15 text-amber-400 border border-amber-500/30' : 'bg-rose-500/15 text-rose-400 border border-rose-500/30') }}">
                                        {{ number_format($att->score, 1) }}
                                    </span>
                                </td>

                                {{-- Accuracy --}}
                                <td class="px-5 py-4 text-center text-xs">
                                    <span class="text-emerald-400 font-bold">{{ $att->correct_answers_count }} Benar</span>
                                    <span class="text-gray-500 mx-1">/</span>
                                    <span class="text-rose-400 font-bold">{{ $att->wrong_answers_count }} Salah</span>
                                    <div class="text-[10px] text-gray-400 mt-0.5">({{ $att->total_points_earned }} / {{ $att->total_points_possible }} poin)</div>
                                </td>

                                {{-- Duration --}}
                                <td class="px-5 py-4 text-center font-mono text-xs text-gray-300">
                                    {{ $att->formattedDuration() }}
                                </td>

                                {{-- Anti-Cheat Tab Switch / Lock Status --}}
                                <td class="px-5 py-4 text-center">
                                    @if($att->is_locked)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-300 bg-rose-500/25 px-2.5 py-1 rounded-full border border-rose-500/50 animate-pulse">
                                            🔒 TERKUNCI (Strike 3)
                                        </span>
                                    @elseif($quiz->allow_open_book)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-sky-400 bg-sky-500/10 px-2.5 py-1 rounded-full border border-sky-500/20">
                                            📖 Modul Aktif (Bebas)
                                        </span>
                                    @elseif($att->tab_switch_count === 0)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20">
                                            🛡️ Bersih (0)
                                        </span>
                                    @elseif($att->tab_switch_count <= 2)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-400 bg-amber-500/10 px-2.5 py-1 rounded-full border border-amber-500/20">
                                            ⚠️ {{ $att->tab_switch_count }}x Switch
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-400 bg-rose-500/15 px-2.5 py-1 rounded-full border border-rose-500/30">
                                            🚨 {{ $att->tab_switch_count }}x Switch
                                        </span>
                                    @endif
                                </td>

                                {{-- Completed Time --}}
                                <td class="px-5 py-4 text-center text-xs text-gray-400">
                                    {{ $att->completed_at ? $att->completed_at->format('d M Y, H:i') : '-' }}
                                </td>

                                {{-- Actions --}}
                                <td class="px-5 py-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        {{-- Remote Unlock Button if attempt is locked --}}
                                        @if($att->is_locked)
                                            <form method="POST" action="{{ route('admin.quizzes.attempts.unlock', [$quiz, $att]) }}" class="inline"
                                                  onsubmit="confirmAction(event, @js("Buka kunci pengerjaan untuk mahasiswa {$att->student_name} ({$att->nim})? Mahasiswa akan dapat melanjutkan kuis kembali."), 'Ya, Buka Kunci', false)">
                                                @csrf
                                                <button type="submit"
                                                        class="px-2.5 py-1.5 rounded-lg bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-500/40 text-emerald-400 text-xs font-semibold flex items-center gap-1 transition-colors"
                                                        title="Buka Kunci Mahasiswa">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                                    <span>Buka Kunci</span>
                                                </button>
                                            </form>
                                        @endif

                                        {{-- Detail Modal Button --}}
                                        <button type="button"
                                                @click="viewAttemptDetail(@js($att))"
                                                class="px-2.5 py-1.5 rounded-lg bg-[#142019] hover:bg-[#1E3327] border border-[#1E3327] text-gray-300 hover:text-emerald-400 text-xs font-medium transition-colors"
                                                title="Lihat Rincian Jawaban">
                                            Rincian
                                        </button>

                                        {{-- Delete Attempt --}}
                                        <form method="POST" action="{{ route('admin.quizzes.attempts.destroy', [$quiz, $att]) }}" class="inline"
                                              onsubmit="confirmAction(event, @js("Hapus sesi pengerjaan oleh mahasiswa {$att->student_name} ({$att->nim})?"), 'Ya, Hapus', true)">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="p-1.5 text-gray-500 hover:text-red-400 transition-colors" title="Hapus Riwayat">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-[#1A2820]">
                {{ $attempts->links() }}
            </div>
        @endif
    </div>

    {{-- Detail Attempt Modal (Pop-up Lembar Jawaban Mahasiswa - Teleported to body for 100% full-screen blur coverage) --}}
    <template x-teleport="body">
        <div x-show="showDetailModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 overflow-y-auto bg-black/85 backdrop-blur-md flex items-center justify-center p-3 sm:p-6"
             style="display: none; z-index: 99999;"
             @keydown.escape.window="showDetailModal = false">

            <div @click.away="showDetailModal = false"
                 id="quiz-attempt-printable-card"
                 class="bg-[#0F1713] border border-[#1A2820] rounded-3xl w-full max-w-4xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden relative">
                
                {{-- Modal Header Bar --}}
                <div class="px-6 py-4 border-b border-[#1A2820] bg-[#090D0B]/80 backdrop-blur-md flex items-center justify-between flex-shrink-0 z-10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500/10 border border-emerald-500/25 flex items-center justify-center text-emerald-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-white leading-tight">Lembar Jawaban & Evaluasi Mahasiswa</h3>
                            <p class="text-xs text-gray-400" x-text="selectedAttempt ? selectedAttempt.student_name + ' (' + selectedAttempt.nim + ')' : ''"></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                @click="printAttempt()"
                                class="px-3 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 text-emerald-400 hover:text-emerald-300 text-xs font-semibold flex items-center gap-1.5 transition-colors no-print cursor-pointer"
                                title="Cetak atau Simpan PDF Lembar Jawaban">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Cetak PDF</span>
                        </button>
                        <button type="button" @click="showDetailModal = false" class="text-gray-400 hover:text-white p-2 rounded-lg hover:bg-gray-800 transition-colors no-print" title="Tutup Modal (Esc)">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Modal Scrollable Content --}}
                <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-6">
                    <template x-if="selectedAttempt">
                        <div class="space-y-6">

                            {{-- ─── 1. HERO SCORE CELEBRATION CARD ─── --}}
                            <div class="bg-[#0F1713] border border-[#1A2820] rounded-3xl p-6 sm:p-8 text-center relative overflow-hidden shadow-2xl">
                                <div class="absolute -right-20 -top-20 w-72 h-72 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
                                <div class="absolute -left-20 -bottom-20 w-72 h-72 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>

                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 mb-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>Pengerjaan Kuis Selesai</span>
                                </div>

                                <h1 class="text-xl sm:text-2xl font-bold text-white heading-font mb-1">
                                    {{ $quiz->title }}
                                </h1>
                                <p class="text-xs text-gray-400 mb-6">
                                    Mahasiswa: <strong class="text-white" x-text="selectedAttempt.student_name"></strong>
                                    (<span x-text="selectedAttempt.nim"></span>)
                                    <template x-if="selectedAttempt.kelas">
                                        <span class="ml-2 px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20" x-text="'Kelas ' + selectedAttempt.kelas"></span>
                                    </template>
                                </p>

                                {{-- Score Big Ring --}}
                                <div class="inline-flex flex-col items-center justify-center w-36 h-36 sm:w-44 sm:h-44 rounded-full bg-[#10241A] dark:bg-gradient-to-tr dark:from-[#131E17] dark:to-[#1A2D23] border-4 border-emerald-500 shadow-2xl shadow-emerald-500/20 mb-4">
                                    <span class="text-3xl sm:text-5xl font-extrabold !text-white heading-font tracking-tight font-mono"
                                          x-text="parseFloat(selectedAttempt.score).toFixed(1)">
                                    </span>
                                    <span class="text-xs font-bold !text-emerald-400 uppercase tracking-widest mt-0.5">Skor Akhir</span>
                                </div>

                                {{-- Grade Feedback Message --}}
                                <div class="max-w-md mx-auto mb-6 text-sm font-bold">
                                    <template x-if="selectedAttempt.score >= 85">
                                        <p class="text-emerald-300">🏆 Luar Biasa! Mahasiswa menunjukkan penguasaan materi praktikum yang sangat baik.</p>
                                    </template>
                                    <template x-if="selectedAttempt.score >= 70 && selectedAttempt.score < 85">
                                        <p class="text-teal-300">🎉 Bagus Sekali! Nilai Anda di atas standar kompetensi praktikum.</p>
                                    </template>
                                    <template x-if="selectedAttempt.score >= 50 && selectedAttempt.score < 70">
                                        <p class="text-amber-300">👍 Cukup Bagus! Mahasiswa telah memahami sebagian besar konsep materi.</p>
                                    </template>
                                    <template x-if="selectedAttempt.score < 50">
                                        <p class="text-rose-300">📚 Tetap Semangat! Mahasiswa disarankan mempelajari kembali materi sebelum praktikum berikutnya.</p>
                                    </template>
                                </div>

                                {{-- 4 Metrics Breakdown Cards --}}
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 max-w-2xl mx-auto pt-4 border-t border-[#1A2820]">
                                    <div class="p-3 rounded-2xl bg-[#090D0B] border border-[#1A2820] text-center">
                                        <span class="text-[10px] text-gray-400 uppercase font-semibold block">Jawaban Benar</span>
                                        <span class="text-base font-bold text-emerald-400 mt-0.5 block" x-text="selectedAttempt.correct_answers_count + ' Soal'"></span>
                                    </div>
                                    <div class="p-3 rounded-2xl bg-[#090D0B] border border-[#1A2820] text-center">
                                        <span class="text-[10px] text-gray-400 uppercase font-semibold block">Jawaban Salah</span>
                                        <span class="text-base font-bold text-rose-400 mt-0.5 block" x-text="selectedAttempt.wrong_answers_count + ' Soal'"></span>
                                    </div>
                                    <div class="p-3 rounded-2xl bg-[#090D0B] border border-[#1A2820] text-center">
                                        <span class="text-[10px] text-gray-400 uppercase font-semibold block">Waktu Selesai</span>
                                        <span class="text-base font-bold text-sky-400 mt-0.5 block" x-text="selectedAttempt.formatted_duration || formatDuration(selectedAttempt.duration_seconds)"></span>
                                    </div>
                                    <div class="p-3 rounded-2xl bg-[#090D0B] border border-[#1A2820] text-center">
                                        <span class="text-[10px] text-gray-400 uppercase font-semibold block">Pengawas Anti-Cheat</span>
                                        <span class="text-base font-bold mt-0.5 block"
                                              :class="selectedAttempt.tab_switch_count === 0 ? 'text-emerald-400' : 'text-amber-400'"
                                              x-text="selectedAttempt.tab_switch_count === 0 ? '0 Switch 🛡️' : selectedAttempt.tab_switch_count + 'x Switch'"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- ─── 2. REVIEW ANSWERS & EXPLANATIONS SECTION ─── --}}
                            <div class="bg-[#0F1713] border border-[#1A2820] rounded-3xl p-6 sm:p-8 space-y-5">
                                <div class="flex items-center gap-3 pb-3 border-b border-[#1A2820]">
                                    <div class="w-10 h-10 rounded-2xl bg-amber-500/10 border border-amber-500/25 flex items-center justify-center text-amber-400 text-lg">
                                        💡
                                    </div>
                                    <div>
                                        <h2 class="text-base font-bold text-white heading-font">Lembar Jawaban & Pembahasan Kuis</h2>
                                        <p class="text-xs text-gray-400">Tinjau evaluasi butir soal, pilihan jawaban mahasiswa, kunci jawaban yang tepat, dan catatan instruktur</p>
                                    </div>
                                </div>

                                <div class="space-y-5">
                                    {{-- Empty state if attempt has no recorded answers --}}
                                    <template x-if="!selectedAttempt.answers || selectedAttempt.answers.length === 0">
                                        <div class="py-10 px-4 text-center text-gray-500 bg-[#090D0B] border border-[#1A2820] rounded-2xl">
                                            <div class="w-10 h-10 mx-auto mb-2 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            </div>
                                            <p class="text-xs font-semibold text-gray-300">Belum ada rincian butir soal yang tersimpan untuk sesi pengerjaan ini.</p>
                                            <p class="text-[11px] text-gray-500 mt-1">Sesi pengerjaan dicatat dengan skor akhir tanpa rekaman butir lembar jawaban.</p>
                                        </div>
                                    </template>

                                    <template x-for="(ans, idx) in (selectedAttempt.answers || [])" :key="ans.id || idx">
                                        <div class="bg-[#090D0B] border border-[#1A2820] rounded-2xl p-5 shadow-sm transition-all"
                                             :class="ans.is_correct ? 'border-l-4 border-l-emerald-500' : (ans.points_earned > 0 ? 'border-l-4 border-l-amber-500' : 'border-l-4 border-l-rose-500')">

                                            {{-- Header Pertanyaan --}}
                                            <div class="flex items-center justify-between gap-3 mb-3 pb-3 border-b border-[#16221B] flex-wrap">
                                                <div class="flex items-center gap-2">
                                                    <span class="font-mono text-xs font-bold text-gray-300 bg-[#142019] border border-[#1E3327] px-2.5 py-1 rounded-lg"
                                                          x-text="'Soal #' + (idx + 1)"></span>
                                                    <span class="text-xs text-gray-400 font-medium"
                                                          x-text="(ans.points_earned > 0 ? '+' + ans.points_earned : '0') + ' / ' + (ans.question ? ans.question.points : 0) + ' Poin'"></span>
                                                    <template x-if="ans.question && ans.question.question_type === 'multi_select'">
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/20 text-purple-300 border border-purple-500/30">
                                                            Pilihan Jamak
                                                        </span>
                                                    </template>
                                                </div>

                                                <div>
                                                    <template x-if="ans.is_correct">
                                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                                            Jawaban Benar
                                                        </span>
                                                    </template>
                                                    <template x-if="!ans.is_correct && ans.points_earned > 0">
                                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                            Benar Sebagian
                                                        </span>
                                                    </template>
                                                    <template x-if="!ans.is_correct && (!ans.points_earned || ans.points_earned <= 0)">
                                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                                            Jawaban Salah
                                                        </span>
                                                    </template>
                                                </div>
                                            </div>

                                            {{-- Gambar Soal (Jika ada) --}}
                                            <template x-if="ans.question && ans.question.image_url">
                                                <div class="mb-3 flex items-center justify-center">
                                                    <button type="button"
                                                            @mouseenter="showCyberHoverBubble($event, ans.question.image_url)"
                                                            @mousemove="updateCyberHoverBubblePos($event)"
                                                            @mouseleave="hideCyberHoverBubble()"
                                                            @click="openCyberLightbox(ans.question.image_url, 'Gambar Soal #' + (idx + 1))"
                                                            class="inline-block group cursor-zoom-in focus:outline-none rounded-2xl overflow-hidden border border-[#1A2820] bg-black/40 hover:border-emerald-500/40 p-2 transition-all shadow-sm">
                                                        <img :src="ans.question.image_url" alt="Gambar Soal" class="max-h-64 w-auto object-contain rounded-xl group-hover:scale-[1.01] transition-transform">
                                                    </button>
                                                </div>
                                            </template>

                                            {{-- Teks Pertanyaan --}}
                                            <div class="text-sm sm:text-base font-bold text-white mb-4 leading-relaxed"
                                                 x-html="ans.question ? (ans.question.formatted_text || ans.question.question_text) : 'Pertanyaan'"></div>

                                            {{-- Status Tidak Dijawab (Jika Mahasiswa Mengosongkan Soal) --}}
                                            <template x-if="!hasStudentAnswer(ans)">
                                                <div class="mb-3 px-3 py-2 rounded-xl bg-amber-500/10 border border-amber-500/25 text-amber-300 text-xs flex items-center gap-2">
                                                    <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                    <span class="font-medium">Mahasiswa tidak memilih jawaban / tidak menjawab butir soal ini.</span>
                                                </div>
                                            </template>

                                            {{-- Options Grid (Pilihan Ganda / Pilihan Jamak / Benar-Salah) --}}
                                            <template x-if="ans.question && ans.question.options && ans.question.options.length > 0 && ans.question.question_type !== 'fill_blank'">
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                                    <template x-for="(opt, optIdx) in ans.question.options" :key="opt.id || optIdx">
                                                        <div class="p-3 rounded-xl border flex items-start justify-between gap-2 shadow-sm transition-all"
                                                             :class="isOptSelected(ans, opt.id)
                                                                ? (opt.is_correct
                                                                    ? 'border-2 border-emerald-500 bg-[#0E2018] text-white shadow-emerald-500/10'
                                                                    : 'border-2 border-rose-500 bg-[#221013] text-white shadow-rose-500/10')
                                                                : 'border border-[#1A2820] bg-[#090D0B]/60 text-gray-400'">
                                                            
                                                            <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                                                <span class="w-6 h-6 rounded-lg font-bold text-xs flex items-center justify-center flex-shrink-0 mt-0.5"
                                                                      :class="isOptSelected(ans, opt.id)
                                                                        ? (opt.is_correct ? 'bg-emerald-500 text-white' : 'bg-rose-500 text-white')
                                                                        : 'bg-[#142019] text-gray-400'"
                                                                      x-text="['A','B','C','D','E','F'][optIdx] || (optIdx + 1)"></span>

                                                                <div class="min-w-0 flex-1">
                                                                    <template x-if="opt.image_url">
                                                                        <div class="mb-1.5 inline-block">
                                                                            <button type="button"
                                                                                    @mouseenter="showCyberHoverBubble($event, opt.image_url)"
                                                                                    @mousemove="updateCyberHoverBubblePos($event)"
                                                                                    @mouseleave="hideCyberHoverBubble()"
                                                                                    @click="openCyberLightbox(opt.image_url, 'Gambar Opsi ' + (['A','B','C','D','E','F'][optIdx] || ''))"
                                                                                    class="block group cursor-zoom-in focus:outline-none rounded-lg overflow-hidden border border-white/10 bg-black/40 hover:border-emerald-500/40 p-1 transition-all">
                                                                                <img :src="opt.image_url" alt="Gambar Opsi" class="max-h-20 w-auto object-contain group-hover:scale-105 transition-transform">
                                                                            </button>
                                                                        </div>
                                                                    </template>
                                                                    <div class="font-semibold block leading-snug"
                                                                         :class="isOptSelected(ans, opt.id)
                                                                            ? (opt.is_correct ? 'text-emerald-100' : 'text-rose-100')
                                                                            : 'text-gray-300'"
                                                                         x-html="opt.formatted_text || opt.option_text"></div>
                                                                </div>
                                                            </div>

                                                            {{-- Status Badge Mahasiswa --}}
                                                            <div class="shrink-0 flex items-center">
                                                                <template x-if="isOptSelected(ans, opt.id)">
                                                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md flex items-center gap-1 shadow-sm"
                                                                          :class="opt.is_correct ? 'bg-emerald-500 text-white' : 'bg-rose-500 text-white'">
                                                                        <template x-if="opt.is_correct">
                                                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                                                        </template>
                                                                        <template x-if="!opt.is_correct">
                                                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                                                        </template>
                                                                        <span x-text="opt.is_correct ? 'Pilihan Mahasiswa' : 'Pilihan Mahasiswa (Salah)'"></span>
                                                                    </span>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            {{-- Isian Rumpang Evaluation Grid --}}
                                            <template x-if="ans.question && ans.question.question_type === 'fill_blank'">
                                                <div class="space-y-2 text-xs">
                                                    <div class="p-3.5 rounded-xl bg-[#070B09] border border-[#1A2820]">
                                                        <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2.5 flex items-center justify-between">
                                                            <span>Evaluasi Jawaban Isian Rumpang:</span>
                                                            <span class="text-[10px] text-gray-500 font-mono" x-text="(ans.question.options ? ans.question.options.length : 0) + ' Kolom Blank'"></span>
                                                        </div>
                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                            <template x-for="(bOpt, bIdx) in (ans.question.options || [])" :key="bOpt.id || bIdx">
                                                                <div class="p-3 rounded-xl border transition-all"
                                                                     :class="getBlankStatusClass(ans, bIdx, bOpt)">
                                                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-md"
                                                                              :class="getBlankBadgeClass(ans, bIdx, bOpt)"
                                                                              x-text="'Blank #' + (bIdx + 1)"></span>
                                                                        <span class="text-[10px] font-semibold"
                                                                              :class="isUserBlankCorrect(ans, bIdx, bOpt) ? 'text-emerald-400' : 'text-rose-400'"
                                                                              x-text="isUserBlankCorrect(ans, bIdx, bOpt) ? '✓ Benar' : '✗ Salah'"></span>
                                                                    </div>
                                                                    <div class="text-[11px] text-gray-300 mb-1">
                                                                        Jawaban Mhs: <strong class="text-white font-mono" x-text="getUserBlankAnswer(ans, bIdx) || '(tidak dijawab)'"></strong>
                                                                    </div>
                                                                    <div class="text-[11px] text-gray-400">
                                                                        Kunci Jawaban: <span class="text-emerald-300 font-mono" x-text="bOpt.option_text"></span>
                                                                    </div>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            {{-- ─── BAGIAN PEMBAHASAN & KUNCI JAWABAN ─── --}}
                                            <div class="mt-4 p-4 rounded-xl border text-xs"
                                                 :class="ans.is_correct
                                                    ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-200'
                                                    : 'bg-[#0A1410] border-emerald-500/40 text-emerald-100'">
                                                
                                                {{-- Baris Kunci / Status Jawaban --}}
                                                <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
                                                    {{-- JIKA BENAR --}}
                                                    <template x-if="ans.is_correct">
                                                        <div class="flex items-center gap-2 font-bold text-emerald-400 text-xs sm:text-sm">
                                                            <span class="w-5 h-5 rounded-full bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-300 text-xs">✓</span>
                                                            <span>Jawaban Mahasiswa Benar:</span>
                                                            <span class="text-emerald-300 font-semibold" x-html="getCorrectAnswerText(ans)"></span>
                                                        </div>
                                                    </template>
                                                    {{-- JIKA SALAH / TIDAK DIJAWAB --}}
                                                    <template x-if="!ans.is_correct">
                                                        <div class="flex items-center gap-2 font-bold text-emerald-400 text-xs sm:text-sm">
                                                            <span class="w-5 h-5 rounded-full bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-300 text-xs">🔑</span>
                                                            <span>Kunci Jawaban Benar:</span>
                                                            <span class="text-emerald-200 font-semibold" x-html="getCorrectAnswerText(ans)"></span>
                                                        </div>
                                                    </template>

                                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md"
                                                          :class="ans.is_correct ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30'"
                                                          x-text="ans.is_correct ? 'Tepat (+ ' + (ans.points_earned || 0) + ' Poin)' : 'Kunci Tepat'"></span>
                                                </div>

                                                {{-- Isi Catatan Pembahasan --}}
                                                <div class="pt-2 border-t border-emerald-500/20">
                                                    <div class="flex items-start gap-2">
                                                        <span class="font-bold shrink-0 flex items-center gap-1 text-emerald-400">
                                                            <span>💡</span> Pembahasan:
                                                        </span>
                                                        <div class="leading-relaxed text-gray-300 flex-1">
                                                            <template x-if="ans.question && ans.question.explanation">
                                                                <span x-text="ans.question.explanation"></span>
                                                            </template>
                                                            <template x-if="!ans.question || !ans.question.explanation">
                                                                <span class="italic text-gray-400" x-text="ans.is_correct ? 'Jawaban mahasiswa sudah tepat dan sesuai dengan materi praktikum.' : 'Tidak ada catatan pembahasan tambahan untuk soal ini.'"></span>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                        </div>
                    </template>
                </div>

                {{-- Modal Footer --}}
                <div class="px-6 py-4 border-t border-[#1A2820] bg-[#090D0B]/80 backdrop-blur-md flex items-center justify-between flex-shrink-0 no-print">
                    <button type="button"
                            @click="printAttempt()"
                            class="px-4 py-2 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 text-emerald-400 text-xs font-semibold flex items-center gap-2 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Lembar Jawaban (PDF)</span>
                    </button>
                    <button type="button" @click="showDetailModal = false"
                            class="px-5 py-2 rounded-xl bg-gray-800 hover:bg-gray-700 text-gray-200 text-xs font-semibold transition-colors">
                        Tutup Lembar Jawaban
                    </button>
                </div>
            </div>
        </div>
    </template>

</div>

<style>
@media print {
    body * {
        visibility: hidden !important;
    }
    #quiz-attempt-printable-card, #quiz-attempt-printable-card * {
        visibility: visible !important;
    }
    #quiz-attempt-printable-card {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        max-height: none !important;
        overflow: visible !important;
        background: #ffffff !important;
        color: #111827 !important;
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
        z-index: 999999 !important;
    }
    .no-print, .no-print * {
        display: none !important;
        visibility: hidden !important;
    }
    #quiz-attempt-printable-card h1,
    #quiz-attempt-printable-card h2,
    #quiz-attempt-printable-card h3,
    #quiz-attempt-printable-card strong,
    #quiz-attempt-printable-card .text-white,
    #quiz-attempt-printable-card .text-gray-100,
    #quiz-attempt-printable-card .text-gray-200 {
        color: #111827 !important;
    }
    #quiz-attempt-printable-card p,
    #quiz-attempt-printable-card span,
    #quiz-attempt-printable-card .text-gray-300,
    #quiz-attempt-printable-card .text-gray-400 {
        color: #374151 !important;
    }
    #quiz-attempt-printable-card .bg-\[\#0F1713\],
    #quiz-attempt-printable-card .bg-\[\#090D0B\],
    #quiz-attempt-printable-card .bg-\[\#0A1410\],
    #quiz-attempt-printable-card .bg-\[\#090D0B\]\/80 {
        background: #ffffff !important;
        border-color: #e5e7eb !important;
    }
    #quiz-attempt-printable-card .border-\[\#1A2820\],
    #quiz-attempt-printable-card .border-\[\#16221B\] {
        border-color: #e5e7eb !important;
    }
}
</style>

<link href="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/themes/prism-tomorrow.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/prism.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/plugins/autoloader/prism-autoloader.min.js"></script>

<script>
    function resultsManager() {
        return {
            showDetailModal: false,
            selectedAttempt: null,
            printAttempt() {
                window.print();
            },
            init() {
                this.$watch('showDetailModal', (isOpen) => {
                    document.body.style.overflow = isOpen ? 'hidden' : '';
                });
            },
            viewAttemptDetail(attempt) {
                this.selectedAttempt = attempt;
                this.showDetailModal = true;
                this.$nextTick(() => {
                    if (window.Prism) {
                        Prism.highlightAll();
                    }
                });
            },
            isOptSelected(ans, optId) {
                if (!ans) return false;
                const targetId = Number(optId);
                if (ans.selected_option_id && Number(ans.selected_option_id) === targetId) return true;
                if (Array.isArray(ans.selected_option_ids)) {
                    return ans.selected_option_ids.map(Number).includes(targetId);
                }
                return false;
            },
            hasStudentAnswer(ans) {
                if (!ans) return false;
                if (ans.selected_option_id) return true;
                if (Array.isArray(ans.selected_option_ids) && ans.selected_option_ids.length > 0) return true;
                if (ans.text_answer && String(ans.text_answer).trim() !== '') return true;
                return false;
            },
            getUserBlankList(ans) {
                if (!ans || !ans.text_answer) return [];
                try {
                    const parsed = JSON.parse(ans.text_answer);
                    return Array.isArray(parsed) ? parsed : [ans.text_answer];
                } catch (e) {
                    return [ans.text_answer];
                }
            },
            getUserBlankAnswer(ans, bIdx) {
                const list = this.getUserBlankList(ans);
                return list[bIdx] !== undefined ? String(list[bIdx]).trim() : '';
            },
            isUserBlankCorrect(ans, bIdx, bOpt) {
                const userVal = this.getUserBlankAnswer(ans, bIdx).toLowerCase();
                if (!userVal) return false;
                const rawKey = (bOpt && bOpt.option_text ? bOpt.option_text : '').toLowerCase();
                const allowed = rawKey.split('|').map(s => s.trim()).filter(Boolean);
                return allowed.includes(userVal);
            },
            getBlankStatusClass(ans, bIdx, bOpt) {
                const isCorrect = this.isUserBlankCorrect(ans, bIdx, bOpt);
                return isCorrect
                    ? 'border-2 border-emerald-500/80 bg-[#0E2018] text-white shadow-emerald-500/10'
                    : 'border-2 border-rose-500/80 bg-[#221013] text-white shadow-rose-500/10';
            },
            getBlankBadgeClass(ans, bIdx, bOpt) {
                const isCorrect = this.isUserBlankCorrect(ans, bIdx, bOpt);
                return isCorrect ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300';
            },
            escapeHtml(str) {
                return String(str ?? '').replace(/[&<>"']/g, (ch) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;',
                }[ch]));
            },
            getStudentAnswerText(ans) {
                if (!ans || !ans.question || !Array.isArray(ans.question.options)) {
                    return '<span class="italic text-gray-500">Tidak ada jawaban tercatat</span>';
                }
                const letters = ['A','B','C','D','E','F'];

                // Isian Rumpang (Fill in the Blank)
                if (ans.question.question_type === 'fill_blank') {
                    let blanks = [];
                    if (ans.text_answer) {
                        try {
                            const parsed = JSON.parse(ans.text_answer);
                            blanks = Array.isArray(parsed) ? parsed : [ans.text_answer];
                        } catch (e) {
                            blanks = [ans.text_answer];
                        }
                    }
                    if (blanks.length === 0 || blanks.every(b => !b || !String(b).trim())) {
                        return '<span class="italic text-gray-500">Tidak menjawab butir soal ini</span>';
                    }
                    return blanks.map((b, i) => `<span class="inline-block mr-1"><strong>#${i + 1}:</strong> ${b ? this.escapeHtml(b) : '<em class="text-gray-500">(kosong)</em>'}</span>`).join('<br>');
                }

                // Pilihan jamak (multi select)
                if (Array.isArray(ans.selected_option_ids) && ans.selected_option_ids.length > 0) {
                    const selected = ans.question.options.filter(opt => ans.selected_option_ids.map(Number).includes(Number(opt.id)));
                    if (selected.length === 0) {
                        return '<span class="italic text-gray-500">Tidak ada opsi terpilih</span>';
                    }
                    return selected.map(opt => {
                        const idx = ans.question.options.findIndex(o => Number(o.id) === Number(opt.id));
                        const letter = letters[idx] || (idx + 1);
                        return `<span class="inline-block mr-1"><strong>[${letter}]</strong> ${this.escapeHtml(opt.option_text)}</span>`;
                    }).join('<br>');
                }

                // Pilihan tunggal / Benar-Salah
                if (ans.selected_option_id) {
                    const idx = ans.question.options.findIndex(o => Number(o.id) === Number(ans.selected_option_id));
                    const opt = ans.question.options[idx];
                    if (opt) {
                        const letter = letters[idx] || (idx + 1);
                        return `<strong>[${letter}]</strong> ${this.escapeHtml(opt.option_text)}`;
                    }
                }

                return '<span class="italic text-gray-500">Tidak menjawab butir soal ini</span>';
            },
            getCorrectAnswerText(ans) {
                if (!ans || !ans.question || !Array.isArray(ans.question.options)) return '-';
                const letters = ['A','B','C','D','E','F'];

                // Isian Rumpang (Fill in the Blank)
                if (ans.question.question_type === 'fill_blank') {
                    return ans.question.options.map((opt, i) => `<strong>#${i + 1}:</strong> ${this.escapeHtml(opt.option_text)}`).join(', ');
                }

                const correctOpts = ans.question.options.filter(o => o.is_correct);
                if (correctOpts.length === 0) {
                    return '<span class="italic text-gray-500">Kunci jawaban belum disetel</span>';
                }

                return correctOpts.map(opt => {
                    const idx = ans.question.options.findIndex(o => Number(o.id) === Number(opt.id));
                    const letter = letters[idx] || (idx + 1);
                    return `<strong>[${letter}]</strong> ${this.escapeHtml(opt.option_text)}`;
                }).join(', ');
            },
            formatDuration(sec) {
                if (!sec) return '-';
                const m = Math.floor(sec / 60);
                const s = sec % 60;
                return m > 0 ? `${m}m ${s}s` : `${s} detik`;
            }
        };
    }
</script>
@endsection
