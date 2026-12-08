<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>🎮 Live Arena Leaderboard &bull; {{ $quiz->title }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:400,500,600,700,800,900|plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        (function() {
            const saved = localStorage.getItem('projector_arena_theme');
            if (saved === 'light') {
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    <style>
        html:not(.dark) body {
            background-color: #F8FAFC;
            color: #0F172A;
        }
        html.dark body {
            background-color: #050806;
            color: #F3F4F6;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-x: hidden;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .heading-font {
            font-family: 'Outfit', sans-serif;
        }

        /* ─── 3D EMBOSSED METALLIC TYPOGRAPHY ─── */
        html.dark .text-gold-3d {
            background: linear-gradient(180deg, #FFFDF0 0%, #FDE047 30%, #F59E0B 65%, #92400E 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 2px 10px rgba(245, 158, 11, 0.7));
        }
        html:not(.dark) .text-gold-3d {
            background: linear-gradient(180deg, #F59E0B 0%, #D97706 40%, #B45309 80%, #78350F 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 2px 5px rgba(180, 83, 9, 0.3));
        }

        html.dark .text-silver-3d {
            background: linear-gradient(180deg, #FFFFFF 0%, #E2E8F0 30%, #94A3B8 65%, #334155 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 2px 10px rgba(148, 163, 184, 0.7));
        }
        html:not(.dark) .text-silver-3d {
            background: linear-gradient(180deg, #0284C7 0%, #0369A1 40%, #334155 80%, #0F172A 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 2px 5px rgba(2, 132, 199, 0.3));
        }

        html.dark .text-bronze-3d {
            background: linear-gradient(180deg, #FFF7ED 0%, #FDBA74 30%, #EA580C 65%, #7C2D12 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 2px 10px rgba(234, 88, 12, 0.7));
        }
        html:not(.dark) .text-bronze-3d {
            background: linear-gradient(180deg, #EA580C 0%, #C2410C 40%, #9A3412 80%, #7C2D12 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 2px 5px rgba(234, 88, 12, 0.3));
        }

        /* ─── ROTATING SUNBURST HALO BEHIND CHAMPION ─── */
        @keyframes spinHalo {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .halo-spin-gold {
            background: conic-gradient(from 0deg, transparent 0deg, rgba(245, 158, 11, 0.45) 60deg, transparent 120deg, rgba(245, 158, 11, 0.45) 180deg, transparent 240deg, rgba(245, 158, 11, 0.45) 300deg, transparent 360deg);
            animation: spinHalo 10s linear infinite;
        }
        .halo-spin-silver {
            background: conic-gradient(from 0deg, transparent 0deg, rgba(56, 189, 248, 0.35) 90deg, transparent 180deg, rgba(56, 189, 248, 0.35) 270deg, transparent 360deg);
            animation: spinHalo 14s linear infinite;
        }
        .halo-spin-bronze {
            background: conic-gradient(from 0deg, transparent 0deg, rgba(249, 115, 22, 0.35) 90deg, transparent 180deg, rgba(249, 115, 22, 0.35) 270deg, transparent 360deg);
            animation: spinHalo 14s linear infinite reverse;
        }

        /* ─── FLOATING BOUNCE FOR CROWN ─── */
        @keyframes floatBounce {
            0%, 100% { transform: translateY(0) scale(1) rotate(0deg); }
            50% { transform: translateY(-7px) scale(1.05) rotate(2deg); }
        }
        .animate-float {
            animation: floatBounce 2.5s ease-in-out infinite;
        }

        /* ─── RUNNING LASER BEAM ON PEDESTAL RIMS ─── */
        @keyframes laserRun {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }
        .laser-glow {
            position: relative;
            overflow: hidden;
        }
        .laser-glow::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 40%; height: 2px;
            background: linear-gradient(90deg, transparent, #FFFFFF, transparent);
            animation: laserRun 2.8s ease-in-out infinite;
            pointer-events: none;
            z-index: 20;
        }

        /* ─── VOLUMETRIC ARENA SPOTLIGHTS ─── */
        @keyframes spotlightLeft {
            0%, 100% { transform: rotate(-22deg); }
            50% { transform: rotate(-8deg); }
        }
        @keyframes spotlightRight {
            0%, 100% { transform: rotate(22deg); }
            50% { transform: rotate(8deg); }
        }
        .spotlight-left {
            position: absolute;
            top: -120px;
            left: 20%;
            width: 320px;
            height: 750px;
            clip-path: polygon(46% 0%, 54% 0%, 100% 100%, 0% 100%);
            transform-origin: top center;
            animation: spotlightLeft 9s ease-in-out infinite;
            pointer-events: none;
        }
        .spotlight-right {
            position: absolute;
            top: -120px;
            right: 20%;
            width: 320px;
            height: 750px;
            clip-path: polygon(46% 0%, 54% 0%, 100% 100%, 0% 100%);
            transform-origin: top center;
            animation: spotlightRight 9s ease-in-out infinite 1.5s;
            pointer-events: none;
        }
        html.dark .spotlight-left {
            background: linear-gradient(180deg, rgba(245, 158, 11, 0.16) 0%, rgba(245, 158, 11, 0.05) 50%, transparent 85%);
        }
        html.dark .spotlight-right {
            background: linear-gradient(180deg, rgba(16, 185, 129, 0.15) 0%, rgba(6, 182, 212, 0.05) 50%, transparent 85%);
        }
        html:not(.dark) .spotlight-left {
            background: linear-gradient(180deg, rgba(245, 158, 11, 0.14) 0%, rgba(245, 158, 11, 0.03) 50%, transparent 85%);
        }
        html:not(.dark) .spotlight-right {
            background: linear-gradient(180deg, rgba(2, 132, 199, 0.13) 0%, rgba(16, 185, 129, 0.03) 50%, transparent 85%);
        }

        /* ─── HOLOGRAPHIC SCANNER FOR EMPTY SLOTS ─── */
        @keyframes holoScan {
            0% { transform: translateY(-100%); opacity: 0; }
            50% { opacity: 0.8; }
            100% { transform: translateY(200%); opacity: 0; }
        }
        .holo-scanline {
            animation: holoScan 2.4s ease-in-out infinite;
        }

        /* ─── ENERGY PULSE FOR PROGRESS BARS ─── */
        @keyframes energyPulse {
            0%, 100% { filter: brightness(1) drop-shadow(0 0 3px rgba(245, 158, 11, 0.4)); }
            50% { filter: brightness(1.3) drop-shadow(0 0 8px rgba(245, 158, 11, 0.8)); }
        }
        .energy-gold {
            background: linear-gradient(90deg, #D97706 0%, #F59E0B 40%, #FEF08A 70%, #10B981 100%);
            animation: energyPulse 2s ease-in-out infinite;
        }
        .energy-silver {
            background: linear-gradient(90deg, #475569 0%, #38BDF8 40%, #A5F3FC 70%, #10B981 100%);
            animation: energyPulse 2.2s ease-in-out infinite;
        }
        .energy-bronze {
            background: linear-gradient(90deg, #7C2D12 0%, #EA580C 40%, #FED7AA 70%, #10B981 100%);
            animation: energyPulse 2.2s ease-in-out infinite;
        }

        /* ─── CYBER PEDESTAL STYLING ─── */
        html.dark .pedestal-gold-cyber {
            background: linear-gradient(180deg, rgba(245, 158, 11, 0.28) 0%, rgba(146, 64, 14, 0.2) 30%, rgba(10, 16, 13, 0.98) 100%);
            border-top: 3px solid #FDE047;
            border-left: 1px solid rgba(245, 158, 11, 0.45);
            border-right: 1px solid rgba(245, 158, 11, 0.45);
            box-shadow: 0 0 40px -5px rgba(245, 158, 11, 0.35), inset 0 0 25px rgba(245, 158, 11, 0.15);
        }
        html.dark .pedestal-silver-cyber {
            background: linear-gradient(180deg, rgba(56, 189, 248, 0.22) 0%, rgba(51, 65, 85, 0.22) 30%, rgba(10, 16, 13, 0.98) 100%);
            border-top: 3px solid #38BDF8;
            border-left: 1px solid rgba(148, 163, 184, 0.4);
            border-right: 1px solid rgba(148, 163, 184, 0.4);
            box-shadow: 0 0 30px -5px rgba(56, 189, 248, 0.25), inset 0 0 20px rgba(56, 189, 248, 0.1);
        }
        html.dark .pedestal-bronze-cyber {
            background: linear-gradient(180deg, rgba(249, 115, 22, 0.22) 0%, rgba(124, 45, 18, 0.22) 30%, rgba(10, 16, 13, 0.98) 100%);
            border-top: 3px solid #FB923C;
            border-left: 1px solid rgba(249, 115, 22, 0.4);
            border-right: 1px solid rgba(249, 115, 22, 0.4);
            box-shadow: 0 0 30px -5px rgba(249, 115, 22, 0.25), inset 0 0 20px rgba(249, 115, 22, 0.1);
        }

        html:not(.dark) .pedestal-gold-cyber {
            background: linear-gradient(180deg, #FFFBEB 0%, #FEF3C7 35%, #FFFFFF 100%);
            border-top: 4px solid #F59E0B;
            border-left: 1px solid rgba(245, 158, 11, 0.35);
            border-right: 1px solid rgba(245, 158, 11, 0.35);
            border-bottom: 1px solid rgba(245, 158, 11, 0.2);
            box-shadow: 0 20px 35px -5px rgba(245, 158, 11, 0.22), 0 4px 6px -2px rgba(245, 158, 11, 0.08), inset 0 2px 10px rgba(255, 255, 255, 0.9);
        }
        html:not(.dark) .pedestal-silver-cyber {
            background: linear-gradient(180deg, #F0F9FF 0%, #E0F2FE 35%, #FFFFFF 100%);
            border-top: 4px solid #0284C7;
            border-left: 1px solid rgba(2, 132, 199, 0.3);
            border-right: 1px solid rgba(2, 132, 199, 0.3);
            border-bottom: 1px solid rgba(2, 132, 199, 0.15);
            box-shadow: 0 16px 30px -5px rgba(2, 132, 199, 0.18), 0 4px 6px -2px rgba(2, 132, 199, 0.06), inset 0 2px 10px rgba(255, 255, 255, 0.9);
        }
        html:not(.dark) .pedestal-bronze-cyber {
            background: linear-gradient(180deg, #FFF7ED 0%, #FFEDD5 35%, #FFFFFF 100%);
            border-top: 4px solid #EA580C;
            border-left: 1px solid rgba(234, 88, 12, 0.3);
            border-right: 1px solid rgba(234, 88, 12, 0.3);
            border-bottom: 1px solid rgba(234, 88, 12, 0.15);
            box-shadow: 0 16px 30px -5px rgba(234, 88, 12, 0.18), 0 4px 6px -2px rgba(234, 88, 12, 0.06), inset 0 2px 10px rgba(255, 255, 255, 0.9);
        }

        /* ─── EQUALIZER ─── */
        @keyframes eqBar {
            0%, 100% { height: 4px; }
            50% { height: 14px; }
        }
        .eq-bar-1 { animation: eqBar 0.7s ease-in-out infinite; }
        .eq-bar-2 { animation: eqBar 0.5s ease-in-out infinite 0.2s; }
        .eq-bar-3 { animation: eqBar 0.8s ease-in-out infinite 0.4s; }

        /* ─── CHALLENGER CARDS HOVER ─── */
        .challenger-card {
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .challenger-card:hover {
            transform: translateY(-3px) scale(1.01);
            border-color: rgba(16, 185, 129, 0.6);
            box-shadow: 0 10px 25px -4px rgba(16, 185, 129, 0.25);
        }

        /* ─── SELF-CONTAINED THEME SURFACES (NAVBAR, PODIUM, TOP 4-15 BOARD) ─── */
        html.dark header.arena-header {
            background: rgba(9, 15, 12, 0.94);
            border-bottom: 1px solid rgba(26, 40, 32, 0.95);
            box-shadow: 0 18px 36px -12px rgba(0, 0, 0, 0.75);
        }
        html:not(.dark) header.arena-header {
            background: rgba(255, 255, 255, 0.92);
            border-bottom: 1px solid rgba(226, 232, 240, 0.95);
        }

        html.dark .arena-title { color: #F8FAFC; }
        html:not(.dark) .arena-title { color: #0F172A; }

        html.dark .arena-sync-text { color: #94A3B8; }
        html:not(.dark) .arena-sync-text { color: #64748B; }

        html.dark .arena-live-badge {
            background: rgba(16, 185, 129, 0.18);
            color: #6EE7B7;
            border-color: rgba(52, 211, 153, 0.32);
        }
        html:not(.dark) .arena-live-badge {
            background: rgba(16, 185, 129, 0.14);
            color: #065F46;
            border-color: rgba(52, 211, 153, 0.45);
        }

        html.dark .arena-paused-badge {
            background: rgba(245, 158, 11, 0.22);
            color: #FCD34D;
            border-color: rgba(245, 158, 11, 0.48);
        }
        html:not(.dark) .arena-paused-badge {
            background: rgba(245, 158, 11, 0.2);
            color: #92400E;
            border-color: rgba(245, 158, 11, 0.5);
        }

        html.dark .arena-session-badge {
            background: rgba(255, 255, 255, 0.08);
            color: #6EE7B7;
            border-color: rgba(255, 255, 255, 0.16);
        }
        html:not(.dark) .arena-session-badge {
            background: rgba(226, 232, 240, 0.85);
            color: #334155;
            border-color: #CBD5E1;
        }

        html.dark .arena-hud-bar {
            background: rgba(3, 7, 5, 0.72);
            border-color: rgba(255, 255, 255, 0.12);
        }
        html:not(.dark) .arena-hud-bar {
            background: rgba(241, 245, 249, 0.92);
            border-color: #E2E8F0;
        }
        html.dark .arena-hud-label { color: #94A3B8; }
        html:not(.dark) .arena-hud-label { color: #64748B; }
        html.dark .arena-hud-divider { background-color: rgba(255, 255, 255, 0.12); }
        html:not(.dark) .arena-hud-divider { background-color: #CBD5E1; }

        html.dark .arena-btn-neutral {
            background: rgba(255, 255, 255, 0.07);
            color: #E2E8F0;
            border-color: rgba(255, 255, 255, 0.14);
        }
        html.dark .arena-btn-neutral:hover {
            background: rgba(255, 255, 255, 0.14);
            color: #FFFFFF;
        }
        html:not(.dark) .arena-btn-neutral {
            background: #F1F5F9;
            color: #334155;
            border-color: #CBD5E1;
        }
        html:not(.dark) .arena-btn-neutral:hover {
            background: #E2E8F0;
            color: #0F172A;
        }

        html.dark .arena-btn-amber {
            background: rgba(245, 158, 11, 0.18);
            color: #FCD34D;
            border-color: rgba(245, 158, 11, 0.38);
        }
        html.dark .arena-btn-amber:hover {
            background: rgba(245, 158, 11, 0.28);
        }
        html:not(.dark) .arena-btn-amber {
            background: rgba(245, 158, 11, 0.15);
            color: #B45309;
            border-color: rgba(245, 158, 11, 0.35);
        }
        html:not(.dark) .arena-btn-amber:hover {
            background: rgba(245, 158, 11, 0.24);
        }

        html.dark .arena-btn-emerald {
            background: rgba(16, 185, 129, 0.18);
            color: #6EE7B7;
            border-color: rgba(16, 185, 129, 0.4);
        }
        html.dark .arena-btn-emerald:hover {
            background: rgba(16, 185, 129, 0.28);
        }
        html:not(.dark) .arena-btn-emerald {
            background: rgba(16, 185, 129, 0.15);
            color: #047857;
            border-color: rgba(16, 185, 129, 0.35);
        }
        html:not(.dark) .arena-btn-emerald:hover {
            background: rgba(16, 185, 129, 0.24);
        }

        html.dark .arena-avatar-silver { background: #0B1410; color: #A5F3FC; border-color: transparent; }
        html:not(.dark) .arena-avatar-silver { background: #F0F9FF; color: #075985; border-color: rgba(125, 211, 252, 0.6); }

        html.dark .arena-avatar-gold { background: #0B1410; color: #FCD34D; border-color: transparent; }
        html:not(.dark) .arena-avatar-gold { background: #FFFBEB; color: #B45309; border-color: rgba(252, 211, 77, 0.6); }

        html.dark .arena-avatar-bronze { background: #0F1410; color: #FCD34D; border-color: transparent; }
        html:not(.dark) .arena-avatar-bronze { background: #FFF7ED; color: #9A3412; border-color: rgba(253, 186, 116, 0.6); }

        html.dark .arena-leader-pill {
            background: rgba(69, 26, 3, 0.78);
            color: #FCD34D;
            border-color: rgba(245, 158, 11, 0.35);
        }
        html:not(.dark) .arena-leader-pill {
            background: #FEF3C7;
            color: #78350F;
            border-color: #FCD34D;
        }

        html.dark .arena-podium-name { color: #FFFFFF; }
        html:not(.dark) .arena-podium-name { color: #0F172A; }

        html.dark .arena-track-bg { background: rgba(0, 0, 0, 0.65); }
        html:not(.dark) .arena-track-bg { background: rgba(226, 232, 240, 0.9); }

        html.dark .arena-board-panel {
            background: rgba(9, 15, 12, 0.9);
            border-color: #1A2820;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.75);
        }
        html:not(.dark) .arena-board-panel {
            background: rgba(255, 255, 255, 0.96);
            border-color: rgba(226, 232, 240, 0.95);
        }

        html.dark .arena-board-header { border-bottom-color: rgba(255, 255, 255, 0.08); }
        html:not(.dark) .arena-board-header { border-bottom-color: #E2E8F0; }

        html.dark .arena-board-title { color: #F8FAFC; }
        html:not(.dark) .arena-board-title { color: #0F172A; }

        html.dark .arena-board-subtitle { color: #94A3B8; }
        html:not(.dark) .arena-board-subtitle { color: #64748B; }

        html.dark .arena-board-count {
            background: rgba(16, 185, 129, 0.16);
            color: #34D399;
            border-color: rgba(16, 185, 129, 0.32);
        }
        html:not(.dark) .arena-board-count {
            background: rgba(16, 185, 129, 0.1);
            color: #047857;
            border-color: rgba(16, 185, 129, 0.25);
        }

        html.dark .challenger-card {
            background: rgba(12, 21, 17, 0.95);
            border-color: #1A2C22;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
        }
        html.dark .challenger-card:hover {
            background: #111E18;
            border-color: rgba(16, 185, 129, 0.6);
        }
        html:not(.dark) .challenger-card {
            background: rgba(248, 250, 252, 0.92);
            border-color: #E2E8F0;
        }
        html:not(.dark) .challenger-card:hover {
            background: #FFFFFF;
            border-color: rgba(16, 185, 129, 0.5);
        }

        html.dark .challenger-name { color: #F8FAFC; }
        html.dark .challenger-card:hover .challenger-name { color: #6EE7B7; }
        html:not(.dark) .challenger-name { color: #0F172A; }
        html:not(.dark) .challenger-card:hover .challenger-name { color: #047857; }

        html.dark .challenger-meta { color: #94A3B8; }
        html:not(.dark) .challenger-meta { color: #64748B; }
        html.dark .challenger-done { color: #34D399; }
        html:not(.dark) .challenger-done { color: #059669; }

        html.dark .rank-pill-cyan {
            background: rgba(6, 182, 212, 0.2);
            color: #67E8F9;
            border-color: rgba(34, 211, 238, 0.4);
        }
        html:not(.dark) .rank-pill-cyan {
            background: #E0F2FE;
            color: #075985;
            border-color: #7DD3FC;
        }

        html.dark .rank-pill-emerald {
            background: rgba(16, 185, 129, 0.16);
            color: #6EE7B7;
            border-color: rgba(52, 211, 153, 0.32);
        }
        html:not(.dark) .rank-pill-emerald {
            background: #D1FAE5;
            color: #065F46;
            border-color: #6EE7B7;
        }

        html.dark .rank-pill-slate {
            background: rgba(0, 0, 0, 0.55);
            color: #CBD5E1;
            border-color: rgba(255, 255, 255, 0.14);
        }
        html:not(.dark) .rank-pill-slate {
            background: #E2E8F0;
            color: #334155;
            border-color: #CBD5E1;
        }

        html.dark .arena-delta-up {
            background: rgba(16, 185, 129, 0.22);
            color: #6EE7B7;
            border: 1px solid rgba(16, 185, 129, 0.4);
        }
        html:not(.dark) .arena-delta-up {
            background: #D1FAE5;
            color: #047857;
            border: 1px solid #6EE7B7;
        }

        html.dark .arena-delta-down {
            background: rgba(244, 63, 94, 0.22);
            color: #FDA4AF;
            border: 1px solid rgba(244, 63, 94, 0.4);
        }
        html:not(.dark) .arena-delta-down {
            background: #FFE4E6;
            color: #BE123C;
            border: 1px solid #FDA4AF;
        }

        html.dark .arena-delta-flat {
            background: rgba(255, 255, 255, 0.07);
            color: #94A3B8;
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
        html:not(.dark) .arena-delta-flat {
            background: rgba(226, 232, 240, 0.85);
            color: #475569;
            border: 1px solid #CBD5E1;
        }

        html.dark .arena-mini-track {
            background: rgba(0, 0, 0, 0.6);
            border-color: rgba(255, 255, 255, 0.12);
        }
        html:not(.dark) .arena-mini-track {
            background: #E2E8F0;
            border-color: #CBD5E1;
        }

        html.dark .arena-board-empty {
            background: rgba(0, 0, 0, 0.35);
            border-color: rgba(255, 255, 255, 0.12);
        }
        html:not(.dark) .arena-board-empty {
            background: rgba(248, 250, 252, 0.75);
            border-color: #CBD5E1;
        }

        html.dark .arena-slot-card {
            background: rgba(255, 255, 255, 0.03);
            border-color: rgba(255, 255, 255, 0.12);
        }
        html:not(.dark) .arena-slot-card {
            background: #F1F5F9;
            border-color: #CBD5E1;
        }

        [x-cloak] {
            display: none !important;
        }

        /* Custom Dropdown (Sesi & Kelas) */
        .arena-dropdown-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.4rem 0.7rem;
            border-radius: 0.75rem;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.25;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.18s ease;
            white-space: nowrap;
        }
        html.dark .arena-dropdown-btn {
            background: rgba(12, 20, 16, 0.9);
            border-color: rgba(16, 185, 129, 0.3);
            color: #A7F3D0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.35);
        }
        html.dark .arena-dropdown-btn:hover,
        html.dark .arena-dropdown-btn[aria-expanded="true"] {
            background: rgba(16, 30, 23, 0.98);
            border-color: rgba(52, 211, 153, 0.65);
            color: #ECFDF5;
        }
        html:not(.dark) .arena-dropdown-btn {
            background: #FFFFFF;
            border-color: #CBD5E1;
            color: #0F172A;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.07);
        }
        html:not(.dark) .arena-dropdown-btn:hover,
        html:not(.dark) .arena-dropdown-btn[aria-expanded="true"] {
            background: #F8FAFC;
            border-color: #10B981;
            color: #065F46;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.12);
        }

        .arena-dropdown-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 0.5rem);
            z-index: 70;
            min-width: 15.5rem;
            max-width: 20rem;
            border-radius: 1rem;
            padding: 0.4rem;
            overflow: hidden;
        }
        html.dark .arena-dropdown-menu {
            background: rgba(10, 16, 13, 0.98);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(16, 185, 129, 0.28);
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.75), 0 0 0 1px rgba(255, 255, 255, 0.04) inset;
        }
        html:not(.dark) .arena-dropdown-menu {
            background: rgba(255, 255, 255, 0.99);
            backdrop-filter: blur(14px);
            border: 1px solid #CBD5E1;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.16);
        }

        .arena-dropdown-header {
            padding: 0.35rem 0.65rem 0.45rem;
            font-size: 0.625rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            border-bottom: 1px solid transparent;
            margin-bottom: 0.25rem;
        }
        html.dark .arena-dropdown-header {
            color: #64748B;
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }
        html:not(.dark) .arena-dropdown-header {
            color: #64748B;
            border-bottom-color: #E2E8F0;
        }

        .arena-dropdown-list {
            max-height: 16rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .arena-dropdown-item {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            padding: 0.5rem 0.65rem;
            border-radius: 0.65rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.14s ease;
        }
        html.dark .arena-dropdown-item {
            color: #CBD5E1;
            background: transparent;
        }
        html.dark .arena-dropdown-item:hover {
            background: rgba(255, 255, 255, 0.07);
            color: #FFFFFF;
        }
        html.dark .arena-dropdown-item.is-active {
            background: rgba(16, 185, 129, 0.16);
            border-color: rgba(16, 185, 129, 0.32);
            color: #6EE7B7;
            font-weight: 700;
        }
        html:not(.dark) .arena-dropdown-item {
            color: #334155;
            background: transparent;
        }
        html:not(.dark) .arena-dropdown-item:hover {
            background: #F1F5F9;
            color: #0F172A;
        }
        html:not(.dark) .arena-dropdown-item.is-active {
            background: #ECFDF5;
            border-color: #A7F3D0;
            color: #047857;
            font-weight: 700;
        }

        .arena-dropdown-pill {
            font-size: 0.625rem;
            font-weight: 700;
            padding: 0.12rem 0.45rem;
            border-radius: 9999px;
            white-space: nowrap;
        }
        html.dark .arena-dropdown-pill {
            background: rgba(255, 255, 255, 0.08);
            color: #94A3B8;
        }
        html.dark .arena-dropdown-item.is-active .arena-dropdown-pill {
            background: rgba(16, 185, 129, 0.25);
            color: #A7F3D0;
        }
        html:not(.dark) .arena-dropdown-pill {
            background: #E2E8F0;
            color: #475569;
        }
        html:not(.dark) .arena-dropdown-item.is-active .arena-dropdown-pill {
            background: #D1FAE5;
            color: #065F46;
        }
        @media (max-width: 640px) {
            .arena-dropdown-menu {
                max-width: calc(100vw - 1.5rem);
            }
        }
    </style>
</head>
<body x-data="projectorArena()" x-init="initArena()" class="min-h-screen flex flex-col justify-start select-none relative bg-slate-100 dark:bg-[#050806] text-slate-800 dark:text-gray-100 antialiased overflow-x-hidden transition-colors duration-300">

    {{-- Canvas Partikel Ambient & Confetti (Offline Native 60fps Canvas) --}}
    <canvas id="arena-canvas" class="fixed inset-0 pointer-events-none z-50 w-full h-full"></canvas>

    {{-- Volumetric Stage Spotlights --}}
    <div class="spotlight-left"></div>
    <div class="spotlight-right"></div>

    {{-- Background Ambient Daylight / Cyber Glow & Floor Mesh --}}
    <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden">
        {{-- Stadium Central Dome Glow --}}
        <div class="absolute -top-32 left-1/2 -translate-x-1/2 w-[1100px] h-[550px] bg-gradient-to-b from-amber-400/20 via-emerald-500/10 to-transparent dark:from-amber-500/15 dark:via-emerald-500/10 dark:to-transparent blur-3xl rounded-full opacity-80"></div>
        {{-- Ambient Corner Lights --}}
        <div class="absolute top-1/3 -left-48 w-[450px] h-[450px] bg-sky-400/15 dark:bg-cyan-500/12 blur-3xl rounded-full"></div>
        <div class="absolute top-1/3 -right-48 w-[450px] h-[450px] bg-amber-400/15 dark:bg-amber-500/12 blur-3xl rounded-full"></div>
        {{-- Floor Grid Perspective Mesh --}}
        <div class="absolute inset-0 opacity-15 dark:opacity-20"
             :style="theme === 'dark'
                 ? 'background-image: linear-gradient(rgba(16, 185, 129, 0.1) 1px, transparent 1px), linear-gradient(90deg, rgba(16, 185, 129, 0.1) 1px, transparent 1px); background-size: 38px 38px;'
                 : 'background-image: linear-gradient(rgba(100, 116, 139, 0.12) 1px, transparent 1px), linear-gradient(90deg, rgba(100, 116, 139, 0.12) 1px, transparent 1px); background-size: 38px 38px;'">
        </div>
        {{-- Bottom Vignette --}}
        <div class="absolute bottom-0 left-0 right-0 h-48 bg-gradient-to-t from-slate-100 via-slate-100/80 to-transparent dark:from-[#050806] dark:via-[#050806]/80 dark:to-transparent"></div>
    </div>

    {{-- ========================================================================= --}}
    {{-- TOP NAVBAR / HUD HEADER BAR                                               --}}
    {{-- ========================================================================= --}}
    <header class="arena-header relative z-20 border-b border-slate-200/90 dark:border-[#1A2820]/90 bg-white/90 dark:bg-[#090F0C]/90 backdrop-blur-xl px-4 sm:px-8 py-3 flex items-center justify-between gap-4 shadow-sm dark:shadow-2xl transition-colors duration-300">
        {{-- Left: Live Arena Title & Dynamic Status --}}
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-amber-500 via-emerald-600 to-teal-700 flex items-center justify-center text-xl shadow-lg shadow-emerald-950/20 dark:shadow-emerald-950/60 shrink-0 border border-white/20">
                🏆
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <template x-if="sessionStatus === 'paused'">
                        <span class="arena-paused-badge inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest bg-amber-500/25 text-amber-800 dark:text-amber-300 border border-amber-500/50 animate-pulse shadow-sm">
                            <span>⏸️</span> UJIAN DIJEDA (WAKTU BEKU)
                        </span>
                    </template>
                    <template x-if="sessionStatus !== 'paused'">
                        <span class="arena-live-badge inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest bg-emerald-500/15 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 border border-emerald-400/40 dark:border-emerald-400/30 shadow-sm">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-500 dark:bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-600 dark:bg-emerald-400"></span>
                            </span>
                            LIVE ARENA
                        </span>
                    </template>
                    <span class="arena-session-badge px-2 py-0.5 rounded-full text-[10px] font-bold font-mono bg-slate-200/80 dark:bg-white/10 text-slate-700 dark:text-emerald-300 border border-slate-300 dark:border-white/15"
                          x-text="activeSessionBadgeText"></span>
                    <span class="arena-sync-text text-xs text-slate-500 dark:text-gray-400 font-mono tracking-tight" x-text="syncCounterText"></span>
                </div>
                <h1 class="arena-title text-base sm:text-lg font-extrabold text-slate-900 dark:text-white truncate heading-font tracking-tight mt-0.5" title="{{ $quiz->title }}">
                    {{ $quiz->title }}
                </h1>
            </div>
        </div>

        {{-- Center: Stats HUD Metrics Badges --}}
        <div class="arena-hud-bar hidden lg:flex items-center gap-3 bg-slate-100/90 dark:bg-black/50 px-4 py-1.5 rounded-2xl border border-slate-200 dark:border-white/10 shadow-sm dark:shadow-inner transition-colors">
            <div class="flex items-center gap-2 px-2">
                <span class="text-base">👥</span>
                <div class="text-left">
                    <div class="arena-hud-label text-[9px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Total Peserta</div>
                    <div class="arena-title text-sm font-black text-slate-900 dark:text-white font-mono leading-none mt-0.5" x-text="totalStudents">0</div>
                </div>
            </div>
            <div class="arena-hud-divider h-6 w-px bg-slate-300 dark:bg-white/10"></div>
            <div class="flex items-center gap-2 px-2">
                <span class="text-base">🏁</span>
                <div class="text-left">
                    <div class="arena-hud-label text-[9px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Telah Selesai</div>
                    <div class="text-sm font-black text-emerald-600 dark:text-emerald-400 font-mono leading-none mt-0.5">
                        <span x-text="totalCompleted">0</span><span class="text-slate-400 dark:text-gray-500">/</span><span x-text="totalStudents">0</span>
                    </div>
                </div>
            </div>
            <div class="arena-hud-divider h-6 w-px bg-slate-300 dark:bg-white/10"></div>
            <div class="flex items-center gap-2 px-2">
                <span class="text-base">📝</span>
                <div class="text-left">
                    <div class="arena-hud-label text-[9px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Total Soal</div>
                    <div class="text-sm font-black text-amber-600 dark:text-amber-300 font-mono leading-none mt-0.5" x-text="totalQuestions">0</div>
                </div>
            </div>
            <div class="arena-hud-divider h-6 w-px bg-slate-300 dark:bg-white/10"></div>
            <div class="flex items-center gap-2 px-2">
                <span class="text-base">⚡</span>
                <div class="text-left">
                    <div class="arena-hud-label text-[9px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Rata-rata Progres</div>
                    <div class="text-sm font-black text-sky-600 dark:text-cyan-300 font-mono leading-none mt-0.5" x-text="averageProgress + '%'">0%</div>
                </div>
            </div>
        </div>

        {{-- Right: Quick Interactive Controls --}}
        <div class="flex items-center gap-2 shrink-0">
            {{-- Celebrate Button (Manual Hype Confetti Burst) --}}
            <button type="button" @click="celebrateHype()"
                    class="arena-btn-amber px-2.5 py-1.5 rounded-xl bg-amber-500/15 hover:bg-amber-500/25 text-amber-700 dark:text-amber-300 border border-amber-500/30 text-xs font-bold transition-all flex items-center gap-1 hover:scale-105 active:scale-95 shadow-sm"
                    title="Picu Ledakan Konfeti & Selebrasi Musik Arena">
                <span>🎉</span>
                <span class="hidden sm:inline">Selebrasi</span>
            </button>

            {{-- Session Filter (Custom Dropdown) --}}
            <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                <button type="button"
                        @click="open = !open"
                        :aria-expanded="open"
                        class="arena-dropdown-btn"
                        title="Filter Tampilan Berdasarkan Sesi">
                    <span class="w-2 h-2 rounded-full shrink-0"
                          :class="selectedSession === 'all' ? 'bg-sky-400' : 'bg-emerald-500'"></span>
                    <span x-text="selectedSessionButtonLabel"></span>
                    <svg class="w-3.5 h-3.5 opacity-75 transition-transform duration-150 shrink-0"
                         :class="open ? 'rotate-180' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="arena-dropdown-menu"
                     role="listbox" aria-label="Filter Sesi">
                    <div class="arena-dropdown-header">Filter Sesi Arena</div>
                    <div class="arena-dropdown-list">
                        <button type="button"
                                @click="selectSession('current'); open = false"
                                class="arena-dropdown-item"
                                :class="{ 'is-active': selectedSession === 'current' }">
                            <span class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                <span class="truncate" x-text="'Sesi Berjalan (Sesi ' + currentSession + ')'"></span>
                            </span>
                            <span class="arena-dropdown-pill shrink-0">Aktif</span>
                        </button>

                        <template x-for="sess in availableSessions" :key="sess.number">
                            <button type="button"
                                    @click="selectSession(String(sess.number)); open = false"
                                    class="arena-dropdown-item"
                                    :class="{ 'is-active': selectedSession === String(sess.number) }">
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="w-2 h-2 rounded-full shrink-0"
                                          :class="sess.number === currentSession ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                    <span class="truncate" x-text="'Sesi ' + sess.number + (sess.number === currentSession ? ' • Aktif' : '')"></span>
                                </span>
                                <span class="arena-dropdown-pill shrink-0" x-text="sess.count + ' Peserta'"></span>
                            </button>
                        </template>

                        <button type="button"
                                @click="selectSession('all'); open = false"
                                class="arena-dropdown-item"
                                :class="{ 'is-active': selectedSession === 'all' }">
                            <span class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-sky-400 shrink-0"></span>
                                <span class="truncate">Semua Sesi</span>
                            </span>
                            <span class="arena-dropdown-pill shrink-0" x-text="totalAllSessionsStudents + ' Total'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Class Filter (Custom Dropdown, muncul otomatis jika kuis/peserta punya kelas) --}}
            <template x-if="availableClasses.length > 0">
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="arena-dropdown-btn"
                            title="Filter Tampilan Berdasarkan Kelas">
                        <span class="text-[11px] leading-none">🏫</span>
                        <span x-text="selectedKelas ? ('Kelas ' + selectedKelas) : 'Semua Kelas'"></span>
                        <svg class="w-3.5 h-3.5 opacity-75 transition-transform duration-150 shrink-0"
                             :class="open ? 'rotate-180' : ''"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="arena-dropdown-menu"
                         style="min-width: 13rem;"
                         role="listbox" aria-label="Filter Kelas">
                        <div class="arena-dropdown-header">Filter Kelas</div>
                        <div class="arena-dropdown-list">
                            <button type="button"
                                    @click="selectKelas(''); open = false"
                                    class="arena-dropdown-item"
                                    :class="{ 'is-active': !selectedKelas }">
                                <span class="truncate">Semua Kelas</span>
                                <span x-show="!selectedKelas" class="arena-dropdown-pill">✓</span>
                            </button>
                            <template x-for="cls in availableClasses" :key="cls">
                                <button type="button"
                                        @click="selectKelas(cls); open = false"
                                        class="arena-dropdown-item"
                                        :class="{ 'is-active': selectedKelas === cls }">
                                    <span class="truncate" x-text="'Kelas ' + cls"></span>
                                    <span x-show="selectedKelas === cls" class="arena-dropdown-pill">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </template>

            {{-- Link back to monitor --}}
            <a href="{{ route('admin.quizzes.monitor', $quiz) }}"
               class="arena-btn-neutral px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 hover:text-slate-900 dark:text-gray-300 dark:hover:text-white border border-slate-300 dark:border-white/10 text-xs font-bold transition-all flex items-center gap-1.5 hover:scale-105 active:scale-95 shadow-sm"
               title="Kembali ke Panel Pengawasan Admin">
                <span>🗗</span>
                <span class="hidden md:inline">Panel Monitor</span>
            </a>

            {{-- Theme Toggle (Light / Dark Mode) --}}
            <button type="button" @click="toggleTheme()"
                    class="arena-btn-neutral px-3 py-1.5 rounded-xl border text-xs font-bold transition-all flex items-center gap-1.5 hover:scale-105 active:scale-95 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-gray-300 border-slate-300 dark:border-white/10 shadow-sm"
                    :title="theme === 'dark' ? 'Ganti ke Tema Terang (Light Mode)' : 'Ganti ke Tema Gelap (Dark Mode)'">
                <span x-text="theme === 'dark' ? '☀️' : '🌙'"></span>
                <span class="hidden sm:inline" x-text="theme === 'dark' ? 'Terang' : 'Gelap'"></span>
            </button>

            {{-- SFX Toggle with Dynamic Equalizer --}}
            <button type="button" @click="toggleSfx()"
                    :class="sfxEnabled ? 'arena-btn-amber bg-amber-500/15 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 border-amber-500/40 shadow-sm' : 'arena-btn-neutral bg-slate-100 dark:bg-white/5 text-slate-500 dark:text-gray-400 border-slate-300 dark:border-white/10'"
                    class="px-3 py-1.5 rounded-xl border text-xs font-bold transition-all flex items-center gap-1.5 hover:scale-105 active:scale-95 shadow-sm"
                    title="Aktifkan / Nonaktifkan Sound Effect Game">
                <template x-if="sfxEnabled">
                    <div class="flex items-end gap-0.5 h-3.5">
                        <span class="w-1 bg-amber-500 dark:bg-amber-400 rounded-full eq-bar-1"></span>
                        <span class="w-1 bg-amber-500 dark:bg-amber-400 rounded-full eq-bar-2"></span>
                        <span class="w-1 bg-amber-500 dark:bg-amber-400 rounded-full eq-bar-3"></span>
                    </div>
                </template>
                <template x-if="!sfxEnabled">
                    <span>🔇</span>
                </template>
                <span class="hidden sm:inline" x-text="sfxEnabled ? 'SFX ON' : 'SFX OFF'"></span>
            </button>

            {{-- Fullscreen Toggle --}}
            <button type="button" @click="toggleFullscreen()"
                    class="arena-btn-emerald px-3 py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 dark:bg-emerald-500/20 dark:hover:bg-emerald-500/30 text-emerald-700 dark:text-emerald-300 border border-emerald-500/35 dark:border-emerald-500/40 text-xs font-bold transition-all flex items-center gap-1.5 hover:scale-105 active:scale-95 shadow-sm"
                    title="Beralih ke Layar Penuh">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                <span class="hidden sm:inline" x-text="isFullscreen ? 'Normal' : 'Layar Penuh'"></span>
            </button>

            {{-- Refresh Manual Button --}}
            <button type="button" @click="fetchLeaderboard(true)"
                    class="arena-btn-neutral p-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 hover:text-slate-900 dark:text-gray-300 dark:hover:text-white border border-slate-300 dark:border-white/10 text-xs transition-all hover:scale-105 active:scale-95 shadow-sm"
                    :disabled="isLoading" title="Segarkan Data Sekarang">
                <svg class="w-3.5 h-3.5" :class="{'animate-spin text-emerald-500 dark:text-emerald-400': isLoading}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </button>
        </div>
    </header>

    {{-- ========================================================================= --}}
    {{-- MAIN STAGE CONTENT (HERO PODIUM TOP 3 + PAPAN KLASEMEN TOP 15)           --}}
    {{-- ========================================================================= --}}
    <main class="relative z-10 flex-1 px-4 sm:px-6 lg:px-8 py-5 pb-10 max-w-7xl mx-auto w-full flex flex-col justify-start gap-6">

        {{-- Loading Initial State --}}
        <template x-if="isLoading && leaderboard.length === 0">
            <div class="py-24 text-center">
                <div class="w-16 h-16 rounded-3xl bg-emerald-500/15 dark:bg-emerald-500/20 border border-emerald-500/30 dark:border-emerald-500/40 flex items-center justify-center text-3xl mx-auto mb-4 animate-bounce shadow-lg shadow-emerald-500/10 dark:shadow-emerald-500/20">
                    🎮
                </div>
                <h3 class="text-xl font-black text-slate-900 dark:text-white heading-font">Menghubungkan ke Live Arena...</h3>
                <p class="text-xs text-slate-500 dark:text-gray-400 mt-1.5">Mengambil data posisi peserta ujian secara real-time...</p>
            </div>
        </template>

        {{-- Empty State (Belum ada peserta pada sesi/filter terpilih) --}}
        <template x-if="!isLoading && leaderboard.length === 0">
            <div class="py-20 text-center max-w-lg mx-auto">
                <div class="w-20 h-20 rounded-3xl bg-amber-500/10 border-2 border-amber-500/30 flex items-center justify-center text-4xl mx-auto mb-4 animate-pulse shadow-lg shadow-amber-500/10">
                    🏁
                </div>
                <h3 class="text-2xl font-black text-slate-900 dark:text-white heading-font tracking-tight"
                    x-text="selectedSession === 'current' ? 'Sesi ' + currentSession + ' Belum Memiliki Peserta' : 'Arena Belum Memiliki Peserta'"></h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-gray-400 mt-2 leading-relaxed"
                   x-text="selectedSession === 'current' && totalAllSessionsStudents > 0
                        ? 'Menampilkan sesi yang sedang berjalan (Sesi ' + currentSession + '). Belum ada peserta yang masuk pada sesi ini. Peserta sesi sebelumnya tetap tersimpan dan dapat dilihat melalui filter sesi.'
                        : 'Belum ada mahasiswa yang memulai ujian pada filter ini. Minta peserta memasukkan kode akses dan menekan mulai kuis untuk tampil di papan live leaderboard.'">
                </p>
                <template x-if="selectedSession !== 'all' && totalAllSessionsStudents > 0">
                    <div class="mt-5 flex items-center justify-center gap-2.5 flex-wrap">
                        <button type="button" @click="selectedSession = 'all'; onFilterChange()"
                                class="px-4 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 dark:bg-emerald-500/20 dark:hover:bg-emerald-500/30 text-emerald-700 dark:text-emerald-300 border border-emerald-500/35 text-xs font-bold transition-all cursor-pointer">
                            📋 Tampilkan Semua Sesi (<span x-text="totalAllSessionsStudents"></span> Peserta)
                        </button>
                    </div>
                </template>
            </div>
        </template>

        {{-- Active Stage Content --}}
        <div x-show="leaderboard.length > 0" class="space-y-6">

            {{-- ================================================================= --}}
            {{-- ZONE 1: THE GRAND CHAMPIONS PODIUM (TOP 3 ESPORTS ARENA)          --}}
            {{-- ================================================================= --}}
            <div class="relative pt-2 pb-1">

                <div class="grid grid-cols-3 gap-2.5 sm:gap-6 items-end max-w-4xl mx-auto relative z-10">

                    {{-- 🥈 RANK #2: SILVER (LEFT) --}}
                    <div class="flex flex-col items-center">
                        <template x-if="leaderboard.length >= 2">
                            <div class="w-full flex flex-col items-center transition-all duration-500">
                                
                                {{-- Silver Avatar & Aura --}}
                                <div class="relative mb-2 flex flex-col items-center">
                                    {{-- Rotating Cyan Halo --}}
                                    <div class="absolute -inset-2.5 rounded-full halo-spin-silver blur-sm opacity-60 pointer-events-none"></div>

                                    {{-- Avatar Shield --}}
                                    <div class="w-16 sm:w-20 h-16 sm:h-20 rounded-2xl sm:rounded-3xl bg-gradient-to-br from-cyan-300 via-slate-300 to-slate-500 p-1 shadow-[0_0_25px_rgba(56,189,248,0.3)] flex items-center justify-center relative z-10">
                                        <div class="arena-avatar-silver w-full h-full rounded-xl sm:rounded-2xl border flex items-center justify-center font-mono font-black text-xl sm:text-2xl">
                                            <span x-text="getInitials(leaderboard[1].student_name)"></span>
                                        </div>
                                    </div>

                                    {{-- Silver Badge Pill --}}
                                    <div class="mt-2 relative z-10">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-gradient-to-r from-slate-200 via-cyan-200 to-slate-300 text-slate-950 border border-white dark:border-cyan-200/80 shadow-md">
                                            🥈 #2 RUNNER-UP
                                        </span>
                                    </div>
                                </div>

                                {{-- Name & Info --}}
                                <div class="text-center w-full px-1 mb-2.5">
                                    <div class="arena-podium-name font-black text-xs sm:text-base truncate heading-font tracking-tight" x-text="leaderboard[1].student_name"></div>
                                    <div class="flex items-center justify-center gap-1.5 text-[10px] sm:text-xs text-sky-700 dark:text-cyan-300 font-bold truncate mt-0.5">
                                        <span x-text="'Kelas ' + (leaderboard[1].kelas || '-')"></span>
                                        <span>&bull;</span>
                                        <span :class="leaderboard[1].is_completed ? 'text-emerald-600 dark:text-emerald-400 font-black' : 'text-sky-700 dark:text-cyan-200'"
                                              x-text="leaderboard[1].is_completed ? '🏁 Selesai' : (leaderboard[1].answered_count + '/' + leaderboard[1].total_questions)"></span>
                                    </div>
                                    
                                    {{-- Delta Movement --}}
                                    <div class="mt-1 flex items-center justify-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                              :class="getDeltaClass(leaderboard[1].delta)"
                                              x-html="getDeltaHtml(leaderboard[1].delta)"></span>
                                    </div>
                                </div>

                                {{-- Silver Cyber Pedestal Base --}}
                                <div class="w-full h-36 sm:h-48 rounded-t-2xl sm:rounded-t-3xl pedestal-silver-cyber p-3 sm:p-4 flex flex-col justify-between text-center relative overflow-hidden laser-glow">
                                    {{-- 3D Silver Rank Typography --}}
                                    <div class="text-3xl sm:text-4xl font-black text-silver-3d font-mono tracking-wider">2ND</div>

                                    {{-- Holographic Center Crest --}}
                                    <div class="py-1 flex flex-col items-center justify-center">
                                        <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-sky-500/15 dark:bg-cyan-500/10 border border-sky-400/40 dark:border-cyan-400/30 flex items-center justify-center text-lg sm:text-xl shadow-sm dark:shadow-[0_0_15px_rgba(56,189,248,0.2)]">
                                            ⚡
                                        </div>
                                    </div>
                                    
                                    {{-- Progress Energy Bar --}}
                                    <div class="w-full">
                                        <div class="text-[9px] sm:text-[10px] font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1 flex justify-between">
                                            <span>Progres Ujian</span>
                                            <span class="font-mono text-sky-700 dark:text-cyan-300 font-black" x-text="leaderboard[1].progress_percent + '%'"></span>
                                        </div>
                                        <div class="arena-track-bg w-full h-2 rounded-full overflow-hidden border border-sky-400/40 dark:border-cyan-400/30 p-0.5">
                                            <div class="h-full energy-silver transition-all duration-500 rounded-full"
                                                 :style="'width: ' + leaderboard[1].progress_percent + '%'"></div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </template>

                        {{-- Holographic Teleporter Slot for Silver (Jika hanya ada 1 peserta) --}}
                        <template x-if="leaderboard.length < 2">
                            <div class="w-full flex flex-col items-center">
                                <div class="w-16 sm:w-20 h-16 sm:h-20 rounded-2xl sm:rounded-3xl border-2 border-dashed border-cyan-500/40 bg-cyan-50/70 dark:bg-cyan-950/20 flex items-center justify-center text-3xl mb-3 relative overflow-hidden animate-pulse">
                                    <span class="opacity-50">🥈</span>
                                    <div class="absolute inset-0 bg-gradient-to-b from-cyan-400/20 via-transparent to-transparent holo-scanline"></div>
                                </div>
                                <div class="w-full h-36 rounded-t-2xl bg-slate-200/60 dark:bg-slate-900/40 border-t-2 border-dashed border-slate-400/60 dark:border-slate-700/60 p-4 flex flex-col items-center justify-center text-center">
                                    <span class="text-xs font-mono font-bold text-cyan-600 dark:text-cyan-400">SLOT #2 TERBUKA</span>
                                    <span class="text-[10px] text-slate-500 dark:text-gray-500 mt-1">Siap Diperebutkan</span>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- 👑 RANK #1: GOLD CHAMPION (CENTER - ELEVATED & TALLEST) --}}
                    <div class="flex flex-col items-center">
                        <template x-if="leaderboard.length >= 1">
                            <div class="w-full flex flex-col items-center transition-all duration-500">
                                
                                {{-- Animated Floating Crown & Golden Aura --}}
                                <div class="relative mb-2 flex flex-col items-center">
                                    {{-- Floating Crown with Sparkles --}}
                                    <div class="text-3xl sm:text-4xl -mb-1 animate-float z-20 filter drop-shadow-[0_0_15px_rgba(245,158,11,0.9)]">
                                        👑
                                    </div>

                                    {{-- Rotating Golden Halo Ring --}}
                                    <div class="absolute top-6 -inset-3 rounded-full halo-spin-gold blur-sm opacity-80 pointer-events-none"></div>

                                    {{-- Avatar Shield (Grand Champion) --}}
                                    <div class="w-20 sm:w-28 h-20 sm:h-28 rounded-2xl sm:rounded-3xl bg-gradient-to-br from-yellow-300 via-amber-400 to-yellow-600 p-1.5 shadow-[0_0_35px_rgba(245,158,11,0.5)] flex items-center justify-center relative z-10">
                                        <div class="arena-avatar-gold w-full h-full rounded-xl sm:rounded-2xl border flex items-center justify-center font-mono font-black text-2xl sm:text-4xl">
                                            <span x-text="getInitials(leaderboard[0].student_name)"></span>
                                        </div>
                                    </div>

                                    {{-- Gold Champion Ribbon Pill --}}
                                    <div class="mt-2 relative z-10">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-gradient-to-r from-amber-300 via-yellow-400 to-amber-500 text-slate-950 shadow-lg border border-white dark:border-amber-200/80 whitespace-nowrap animate-pulse">
                                            <span>🥇</span> #1 JUARA ARENA
                                        </span>
                                    </div>
                                </div>

                                {{-- Name & Info --}}
                                <div class="text-center w-full px-1 mb-2.5">
                                    <div class="arena-podium-name font-black text-sm sm:text-xl truncate heading-font tracking-tight drop-shadow-sm dark:drop-shadow" x-text="leaderboard[0].student_name"></div>
                                    <div class="flex items-center justify-center gap-1.5 text-xs sm:text-sm text-amber-700 dark:text-amber-300 font-extrabold truncate mt-0.5">
                                        <span x-text="'Kelas ' + (leaderboard[0].kelas || '-')"></span>
                                        <span>&bull;</span>
                                        <span :class="leaderboard[0].is_completed ? 'text-emerald-600 dark:text-emerald-400 font-black' : 'text-amber-700 dark:text-amber-200'"
                                              x-text="leaderboard[0].is_completed ? '🏁 Selesai' : (leaderboard[0].answered_count + '/' + leaderboard[0].total_questions + ' Soal')"></span>
                                    </div>
                                    
                                    {{-- Delta Movement --}}
                                    <div class="mt-1 flex items-center justify-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-black shadow-sm"
                                              :class="getDeltaClass(leaderboard[0].delta)"
                                              x-html="getDeltaHtml(leaderboard[0].delta)"></span>
                                    </div>
                                </div>

                                {{-- Gold Cyber Pedestal Base --}}
                                <div class="w-full h-48 sm:h-60 rounded-t-2xl sm:rounded-t-3xl pedestal-gold-cyber p-4 sm:p-5 flex flex-col justify-between text-center relative overflow-hidden laser-glow shadow-2xl">
                                    {{-- 3D Gold Rank Typography --}}
                                    <div class="text-4xl sm:text-6xl font-black text-gold-3d font-mono tracking-tight">1ST</div>

                                    {{-- Holographic Center Trophy Crest --}}
                                    <div class="py-1 flex flex-col items-center justify-center">
                                        <div class="w-12 h-12 sm:w-16 sm:h-16 rounded-2xl bg-amber-400/20 dark:bg-amber-400/15 border border-amber-400/50 dark:border-amber-400/40 flex items-center justify-center text-2xl sm:text-3xl shadow-sm dark:shadow-[0_0_20px_rgba(245,158,11,0.3)]">
                                            🏆
                                        </div>
                                        <span class="arena-leader-pill mt-1 text-[9px] font-mono font-black uppercase tracking-widest px-2 py-0.5 rounded-full border">
                                            PEMIMPIN
                                        </span>
                                    </div>
                                    
                                    {{-- Progress Energy Bar --}}
                                    <div class="w-full">
                                        <div class="text-[10px] sm:text-xs font-black text-amber-900 dark:text-amber-200 uppercase tracking-wider mb-1 flex justify-between">
                                            <span>Progres Ujian</span>
                                            <span class="font-mono text-amber-700 dark:text-amber-300 font-black" x-text="leaderboard[0].progress_percent + '%'"></span>
                                        </div>
                                        <div class="arena-track-bg w-full h-3 rounded-full overflow-hidden border border-amber-400/50 p-0.5 shadow-inner">
                                            <div class="h-full energy-gold transition-all duration-500 rounded-full"
                                                 :style="'width: ' + leaderboard[0].progress_percent + '%'"></div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </template>
                    </div>

                    {{-- 🥉 RANK #3: BRONZE (RIGHT) --}}
                    <div class="flex flex-col items-center">
                        <template x-if="leaderboard.length >= 3">
                            <div class="w-full flex flex-col items-center transition-all duration-500">
                                
                                {{-- Bronze Avatar & Aura --}}
                                <div class="relative mb-2 flex flex-col items-center">
                                    {{-- Rotating Bronze Halo --}}
                                    <div class="absolute -inset-2.5 rounded-full halo-spin-bronze blur-sm opacity-60 pointer-events-none"></div>

                                    {{-- Avatar Shield --}}
                                    <div class="w-16 sm:w-20 h-16 sm:h-20 rounded-2xl sm:rounded-3xl bg-gradient-to-br from-amber-500 via-orange-600 to-amber-800 p-1 shadow-[0_0_25px_rgba(249,115,22,0.3)] flex items-center justify-center relative z-10">
                                        <div class="arena-avatar-bronze w-full h-full rounded-xl sm:rounded-2xl border flex items-center justify-center font-mono font-black text-xl sm:text-2xl">
                                            <span x-text="getInitials(leaderboard[2].student_name)"></span>
                                        </div>
                                    </div>

                                    {{-- Bronze Badge Pill --}}
                                    <div class="mt-2 relative z-10">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-gradient-to-r from-amber-600 via-orange-500 to-amber-700 border border-white dark:border-orange-300/60 shadow-md" style="color: #FFFFFF !important;">
                                            🥉 #3 KONTENDER
                                        </span>
                                    </div>
                                </div>

                                {{-- Name & Info --}}
                                <div class="text-center w-full px-1 mb-2.5">
                                    <div class="arena-podium-name font-black text-xs sm:text-base truncate heading-font tracking-tight" x-text="leaderboard[2].student_name"></div>
                                    <div class="flex items-center justify-center gap-1.5 text-[10px] sm:text-xs text-orange-800 dark:text-amber-400 font-bold truncate mt-0.5">
                                        <span x-text="'Kelas ' + (leaderboard[2].kelas || '-')"></span>
                                        <span>&bull;</span>
                                        <span :class="leaderboard[2].is_completed ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-orange-800 dark:text-amber-300'"
                                              x-text="leaderboard[2].is_completed ? '🏁 Selesai' : (leaderboard[2].answered_count + '/' + leaderboard[2].total_questions)"></span>
                                    </div>
                                    
                                    {{-- Delta Movement --}}
                                    <div class="mt-1 flex items-center justify-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                              :class="getDeltaClass(leaderboard[2].delta)"
                                              x-html="getDeltaHtml(leaderboard[2].delta)"></span>
                                    </div>
                                </div>

                                {{-- Bronze Cyber Pedestal Base --}}
                                <div class="w-full h-32 sm:h-40 rounded-t-2xl sm:rounded-t-3xl pedestal-bronze-cyber p-3 sm:p-4 flex flex-col justify-between text-center relative overflow-hidden laser-glow">
                                    {{-- 3D Bronze Rank Typography --}}
                                    <div class="text-2xl sm:text-3xl font-black text-bronze-3d font-mono tracking-wider">3RD</div>

                                    {{-- Holographic Center Crest --}}
                                    <div class="py-0.5 flex flex-col items-center justify-center">
                                        <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-2xl bg-orange-500/15 dark:bg-orange-500/10 border border-orange-400/40 dark:border-orange-400/30 flex items-center justify-center text-base sm:text-lg shadow-sm dark:shadow-[0_0_15px_rgba(249,115,22,0.2)]">
                                            🔥
                                        </div>
                                    </div>
                                    
                                    {{-- Progress Energy Bar --}}
                                    <div class="w-full">
                                        <div class="text-[9px] sm:text-[10px] font-bold text-orange-900 dark:text-amber-300 uppercase tracking-wider mb-1 flex justify-between">
                                            <span>Progres Ujian</span>
                                            <span class="font-mono text-orange-700 dark:text-orange-300 font-black" x-text="leaderboard[2].progress_percent + '%'"></span>
                                        </div>
                                        <div class="arena-track-bg w-full h-2 rounded-full overflow-hidden border border-orange-400/40 dark:border-orange-400/30 p-0.5">
                                            <div class="h-full energy-bronze transition-all duration-500 rounded-full"
                                                 :style="'width: ' + leaderboard[2].progress_percent + '%'"></div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </template>

                        {{-- Holographic Teleporter Slot for Bronze (Jika < 3 peserta) --}}
                        <template x-if="leaderboard.length < 3">
                            <div class="w-full flex flex-col items-center">
                                <div class="w-16 sm:w-20 h-16 sm:h-20 rounded-2xl sm:rounded-3xl border-2 border-dashed border-orange-500/40 bg-orange-50/70 dark:bg-orange-950/20 flex items-center justify-center text-3xl mb-3 relative overflow-hidden animate-pulse">
                                    <span class="opacity-50">🥉</span>
                                    <div class="absolute inset-0 bg-gradient-to-b from-orange-400/20 via-transparent to-transparent holo-scanline"></div>
                                </div>
                                <div class="w-full h-32 rounded-t-2xl bg-stone-200/60 dark:bg-stone-900/40 border-t-2 border-dashed border-stone-400/60 dark:border-amber-900/60 p-4 flex flex-col items-center justify-center text-center">
                                    <span class="text-xs font-mono font-bold text-orange-600 dark:text-orange-400">SLOT #3 TERBUKA</span>
                                    <span class="text-[10px] text-slate-500 dark:text-gray-500 mt-1">Siap Diperebutkan</span>
                                </div>
                            </div>
                        </template>
                    </div>

                </div>
            </div>

            {{-- ================================================================= --}}
            {{-- ZONE 2: PAPAN KLASEMEN TOP 15 (PERINGKAT 4 SAMPAI 15)              --}}
            {{-- ================================================================= --}}
            <div class="arena-board-panel rounded-3xl border p-4 sm:p-5 backdrop-blur-md shadow-lg dark:shadow-2xl relative overflow-hidden transition-colors duration-300">
                {{-- Section Title & Filter Info --}}
                <div class="arena-board-header flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 pb-3 border-b">
                    <div class="flex items-center gap-2.5">
                        <div class="arena-btn-emerald w-8 h-8 rounded-xl border flex items-center justify-center text-base shadow-sm">
                            ⚔️
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="arena-board-title text-sm font-extrabold uppercase tracking-wider heading-font">
                                    Papan Klasemen Top 15 (Peringkat 4 - 15)
                                </h3>
                                <span class="arena-board-count px-2 py-0.5 rounded-full text-[10px] font-black font-mono border"
                                      x-text="activeChallengersCount + ' Peserta'"></span>
                            </div>
                        </div>
                    </div>
                    <div class="arena-board-subtitle text-[11px] flex items-center gap-1.5 italic">
                        <span>🔒</span> Skor angka dirahasiakan &bull; Diurutkan otomatis berdasarkan akurasi & waktu
                    </div>
                </div>

                {{-- Tampilan saat ada peserta di peringkat 4 s/d 15 --}}
                <template x-if="leaderboard.length > 3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2.5">
                        <template x-for="(item, idx) in leaderboard.slice(3, 15)" :key="item.id">
                            <div class="p-3 rounded-2xl border challenger-card flex items-center justify-between gap-3 relative overflow-hidden group transition-all">
                                
                                {{-- Left: Rank Badge & Avatar Info --}}
                                <div class="flex items-center gap-2.5 min-w-0">
                                    {{-- Rank Pill --}}
                                    <div class="w-8 h-8 rounded-xl border flex items-center justify-center font-mono font-black text-xs shrink-0 shadow-inner"
                                         :class="item.rank <= 5 ? 'rank-pill-cyan' : (item.rank <= 10 ? 'rank-pill-emerald' : 'rank-pill-slate')">
                                        <span x-text="'#' + item.rank"></span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="challenger-name font-bold text-xs sm:text-sm truncate heading-font transition-colors" x-text="item.student_name"></div>
                                        <div class="challenger-meta flex items-center gap-1.5 text-[10px] mt-0.5 truncate">
                                            <span x-text="'Kelas ' + (item.kelas || '-')"></span>
                                            <span>&bull;</span>
                                            <span :class="item.is_completed ? 'challenger-done font-bold' : ''"
                                                  x-text="item.is_completed ? '🏁 Selesai' : (item.answered_count + '/' + item.total_questions + ' Soal')"></span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Right: Delta Movement & Mini Progress Bar --}}
                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold"
                                          :class="getDeltaClass(item.delta)"
                                          x-html="getDeltaHtml(item.delta)"></span>
                                    
                                    {{-- Mini Progress Bar --}}
                                    <div class="arena-mini-track w-16 h-1.5 rounded-full overflow-hidden border mt-1">
                                        <div class="h-full bg-gradient-to-r from-emerald-500 to-teal-400 dark:from-emerald-400 dark:to-teal-300 transition-all duration-300 rounded-full"
                                             :style="'width: ' + item.progress_percent + '%'"></div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Tampilan saat peserta belum sampai peringkat 4 (Misal: 1 s/d 3 peserta saja) --}}
                <template x-if="leaderboard.length <= 3">
                    <div class="arena-board-empty py-8 px-4 text-center rounded-2xl border border-dashed">
                        <div class="arena-btn-emerald inline-flex items-center justify-center w-12 h-12 rounded-2xl border text-2xl mb-3 animate-pulse">
                            🎯
                        </div>
                        <h4 class="arena-board-title text-sm font-bold heading-font">Slot Papan Klasemen Top 15 Siap Bersaing</h4>
                        <p class="arena-board-subtitle text-xs max-w-md mx-auto mt-1 leading-relaxed">
                            Begitu peserta ke-4 dan seterusnya memulai dan menjawab soal, pergerakan posisi klasemen 4 sampai 15 akan langsung terupdate secara real-time di sini.
                        </p>
                        
                        {{-- Placeholder Slot Preview Badges --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2 mt-4 max-w-3xl mx-auto opacity-75">
                            <template x-for="r in [4, 5, 6, 7, 8, 9]" :key="r">
                                <div class="arena-slot-card p-2 rounded-xl border border-dashed text-center">
                                    <div class="arena-board-title text-[11px] font-mono font-bold" x-text="'#' + r"></div>
                                    <div class="arena-board-subtitle text-[9px] mt-0.5">Slot Terbuka</div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

        </div>
    </main>



    {{-- ========================================================================= --}}
    {{-- JAVASCRIPT ARENA LOGIC, 60FPS AMBIENT PARTICLES & SFX SYNTHESIZER         --}}
    {{-- ========================================================================= --}}
    <script>
        function projectorArena() {
            return {
                theme: localStorage.getItem('projector_arena_theme') || 'dark',
                quizTitle: @json($quiz->title),
                sessionStatus: @json($quiz->session_status ?? 'waiting'),
                currentSession: {{ (int) ($currentSession ?? 1) }},
                selectedSession: 'current',
                availableSessions: @json($sessions ?? [['number' => 1, 'count' => 0]]),
                availableClasses: @json($classes ?? []),
                totalAllSessionsStudents: {{ (int) ($quiz->attempts_count ?? 0) }},
                totalStudents: 0,
                totalCompleted: 0,
                totalQuestions: {{ (int) $quiz->questions_count }},
                leaderboard: [],
                selectedKelas: '',
                previousRanks: {}, // id => rank
                sfxEnabled: true,
                isFullscreen: false,
                isLoading: true,
                lastSyncTime: '',
                syncSecondsLeft: 4,
                audioCtx: null,
                lastAnnouncementId: null,
                pollingInterval: null,
                countdownInterval: null,
                activeParticles: [],
                ambientEmbers: [],
                canvas: null,
                ctx: null,

                initArena() {
                    this.fetchLeaderboard(true);
                    this.initCanvasEngine();

                    // Polling interval setiap 4 detik
                    this.pollingInterval = setInterval(() => {
                        this.fetchLeaderboard();
                    }, 4000);

                    // Countdown visual detik sinkronisasi
                    this.countdownInterval = setInterval(() => {
                        if (this.syncSecondsLeft > 1) {
                            this.syncSecondsLeft--;
                        } else {
                            this.syncSecondsLeft = 4;
                        }
                    }, 1000);

                    // Listener tombol fullscreen ESC
                    document.addEventListener('fullscreenchange', () => {
                        this.isFullscreen = !!document.fullscreenElement;
                    });

                    // Unlock Web Audio API on first user interaction anywhere on the screen
                    document.addEventListener('click', () => {
                        this.initAudioContext();
                    }, { once: true });

                    // Session keep-alive heartbeat: cegah session timeout saat ujian berlangsung lama
                    setInterval(async () => {
                        try {
                            await fetch('{{ route('csrf.refresh') }}');
                        } catch (e) {}
                    }, 5 * 60 * 1000);
                },

                get syncCounterText() {
                    return `Pembaruan dalam ${this.syncSecondsLeft}s`;
                },

                get activeSessionBadgeText() {
                    let base;
                    if (this.selectedSession === 'all') base = 'Semua Sesi';
                    else if (this.selectedSession === 'current') base = `Sesi ${this.currentSession} (Berjalan)`;
                    else base = `Sesi ${this.selectedSession}`;

                    return this.selectedKelas ? `${base} • Kelas ${this.selectedKelas}` : base;
                },

                get selectedSessionButtonLabel() {
                    if (this.selectedSession === 'all') return 'Semua Sesi';
                    if (this.selectedSession === 'current') return `Sesi Berjalan (Sesi ${this.currentSession})`;
                    const found = this.availableSessions.find(s => String(s.number) === String(this.selectedSession));
                    return found ? `Sesi ${found.number} (${found.count} Peserta)` : `Sesi ${this.selectedSession}`;
                },

                selectSession(value) {
                    if (this.selectedSession === value) return;
                    this.selectedSession = value;
                    this.onFilterChange();
                },

                selectKelas(value) {
                    if (this.selectedKelas === value) return;
                    this.selectedKelas = value;
                    this.onFilterChange();
                },

                onFilterChange() {
                    this.previousRanks = {};
                    this.fetchLeaderboard(true);
                },

                get activeChallengersCount() {
                    return Math.max(0, this.leaderboard.length - 3);
                },

                get averageProgress() {
                    if (!this.leaderboard.length) return 0;
                    const total = this.leaderboard.reduce((acc, curr) => acc + (curr.progress_percent || 0), 0);
                    return Math.round(total / this.leaderboard.length);
                },

                async fetchLeaderboard(manual = false) {
                    if (manual) this.isLoading = true;

                    try {
                        const url = new URL('{{ route('admin.quizzes.projector.data', $quiz) }}', window.location.origin);
                        url.searchParams.set('session', this.selectedSession || 'current');
                        if (this.selectedKelas) {
                            url.searchParams.set('kelas', this.selectedKelas);
                        }

                        const res = await fetch(url.toString(), {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        const data = await res.json();

                        if (data.success) {
                            const prevCurrentSession = this.currentSession;
                            this.sessionStatus = data.session_status;
                            if (data.current_session) {
                                this.currentSession = parseInt(data.current_session, 10);
                            }
                            if (Array.isArray(data.sessions)) {
                                this.availableSessions = data.sessions;
                            }
                            if (Array.isArray(data.classes)) {
                                this.availableClasses = data.classes;
                            }
                            if (typeof data.total_all_sessions_students !== 'undefined') {
                                this.totalAllSessionsStudents = data.total_all_sessions_students;
                            }
                            if (this.selectedSession === 'current' && prevCurrentSession !== this.currentSession) {
                                this.previousRanks = {};
                            }

                            this.totalStudents = data.total_students;
                            this.totalCompleted = data.total_completed;
                            this.totalQuestions = data.total_questions;

                            this.processLeaderboardDeltas(data.leaderboard);

                            if (data.latest_announcement && (!this.lastAnnouncementId || data.latest_announcement.id > this.lastAnnouncementId)) {
                                this.lastAnnouncementId = data.latest_announcement.id;
                                const prefix = data.latest_announcement.type === 'warning' ? '⚠️ [RALAT SOAL PENGAWAS]' : (data.latest_announcement.type === 'urgent' ? '🚨 [PERHATIAN DARURAT]' : '📢 [PENGUMUMAN PENGAWAS]');
                                this.updateMarquee(`${prefix}: "${data.latest_announcement.message}" (${data.latest_announcement.time})`);
                            }

                            this.lastSyncTime = new Date().toLocaleTimeString('id-ID');
                            this.syncSecondsLeft = 4;
                        }
                    } catch (err) {
                        console.warn('Projector fetch error:', err);
                    } finally {
                        this.isLoading = false;
                    }
                },

                processLeaderboardDeltas(newList) {
                    let leadChanged = false;
                    let bigMovers = [];

                    const processed = newList.map(item => {
                        const prevRank = this.previousRanks[item.id];
                        let delta = 0; // 0 = sama, >0 = naik, <0 = turun

                        if (prevRank !== undefined) {
                            delta = prevRank - item.rank;
                        }

                        // Deteksi pergantian juara 1
                        if (item.rank === 1 && prevRank !== undefined && prevRank !== 1) {
                            leadChanged = true;
                        }

                        if (delta >= 2) {
                            bigMovers.push({ name: item.student_name, delta: delta });
                        }

                        return {
                            ...item,
                            delta: delta
                        };
                    });

                    // Update memory previous ranks
                    const newRankMap = {};
                    processed.forEach(p => {
                        newRankMap[p.id] = p.rank;
                    });
                    this.previousRanks = newRankMap;

                    this.leaderboard = processed;

                    // Trigger Game SFX & Confetti jika ada peristiwa seru
                    if (leadChanged) {
                        this.triggerLeadChangeEffect(processed[0].student_name);
                    } else if (bigMovers.length > 0) {
                        this.playRankUpSfx();
                        this.updateMarquee(`⚡ ${bigMovers[0].name} melesat naik ${bigMovers[0].delta} peringkat! • Persaingan semakin ketat di papan atas!`);
                    } else if (this.totalCompleted > 0 && this.totalCompleted === this.totalStudents) {
                        this.updateMarquee(`🎉 Seluruh peserta telah menyelesaikan ujian! Selamat kepada para peraih peringkat teratas!`);
                    }
                },

                triggerLeadChangeEffect(leaderName) {
                    this.playLeaderTrumpetSfx();
                    this.fireConfetti();
                    this.updateMarquee(`👑 PERGANTIAN PEMIMPIN! ${leaderName} berhasil merebut posisi Peringkat 1! • ⚡ Siapakah yang akan menandinginya?`);
                },

                celebrateHype() {
                    this.fireConfetti();
                    this.playLeaderTrumpetSfx();
                    this.updateMarquee(`🎉 ARENA SELEBRASI AKTIF! Pertahankan performa terbaik hingga waktu ujian berakhir!`);
                },

                updateMarquee(text) {
                    // Komentator footer dinonaktifkan
                },

                getInitials(name) {
                    if (!name) return '??';
                    const parts = name.trim().split(' ');
                    if (parts.length >= 2) {
                        return (parts[0][0] + parts[1][0]).toUpperCase();
                    }
                    return name.substring(0, 2).toUpperCase();
                },

                getDeltaClass(delta) {
                    if (delta > 0) return 'arena-delta-up';
                    if (delta < 0) return 'arena-delta-down';
                    return 'arena-delta-flat';
                },

                getDeltaHtml(delta) {
                    if (delta > 0) return `▲ +${delta}`;
                    if (delta < 0) return `▼ ${delta}`;
                    return `— Stabil`;
                },

                toggleFullscreen() {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen().catch(err => console.warn(err));
                    } else {
                        if (document.exitFullscreen) document.exitFullscreen();
                    }
                },

                toggleTheme() {
                    this.theme = this.theme === 'dark' ? 'light' : 'dark';
                    localStorage.setItem('projector_arena_theme', this.theme);
                    if (this.theme === 'dark') {
                        document.documentElement.classList.add('dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                    }
                    this.refreshAmbientEmbers();
                },

                refreshAmbientEmbers() {
                    if (!this.canvas) return;
                    const isDark = this.theme === 'dark';
                    this.ambientEmbers.forEach(e => {
                        if (isDark) {
                            e.color = Math.random() > 0.4 ? 'rgba(245, 158, 11,' : 'rgba(16, 185, 129,';
                            e.alpha = Math.random() * 0.6 + 0.2;
                        } else {
                            e.color = Math.random() > 0.4 ? 'rgba(217, 119, 6,' : 'rgba(5, 150, 105,';
                            e.alpha = Math.random() * 0.5 + 0.25;
                        }
                    });
                },

                toggleSfx() {
                    this.sfxEnabled = !this.sfxEnabled;
                    if (this.sfxEnabled) {
                        this.initAudioContext();
                        this.playRankUpSfx();
                    }
                },

                // =============================================================
                // NATIVE WEB AUDIO SYNTHESIZER (100% Offline Tanpa MP3/WAV Eksternal)
                // =============================================================
                initAudioContext() {
                    if (!this.audioCtx) {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (AudioCtx) this.audioCtx = new AudioCtx();
                    }
                    if (this.audioCtx && this.audioCtx.state === 'suspended') {
                        this.audioCtx.resume();
                    }
                },

                playRankUpSfx() {
                    if (!this.sfxEnabled) return;
                    this.initAudioContext();
                    if (!this.audioCtx) return;

                    const now = this.audioCtx.currentTime;
                    const osc = this.audioCtx.createOscillator();
                    const gain = this.audioCtx.createGain();

                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(523.25, now);
                    osc.frequency.setValueAtTime(659.25, now + 0.08);
                    osc.frequency.setValueAtTime(783.99, now + 0.16);

                    gain.gain.setValueAtTime(0.12, now);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);

                    osc.connect(gain);
                    gain.connect(this.audioCtx.destination);

                    osc.start(now);
                    osc.stop(now + 0.36);
                },

                playLeaderTrumpetSfx() {
                    if (!this.sfxEnabled) return;
                    this.initAudioContext();
                    if (!this.audioCtx) return;

                    const now = this.audioCtx.currentTime;
                    [523.25, 659.25, 783.99, 1046.50].forEach((freq, idx) => {
                        const osc = this.audioCtx.createOscillator();
                        const gain = this.audioCtx.createGain();

                        osc.type = 'sawtooth';
                        osc.frequency.setValueAtTime(freq, now + (idx * 0.1));

                        gain.gain.setValueAtTime(0, now + (idx * 0.1));
                        gain.gain.linearRampToValueAtTime(0.15, now + (idx * 0.1) + 0.04);
                        gain.gain.exponentialRampToValueAtTime(0.001, now + (idx * 0.1) + 0.4);

                        osc.connect(gain);
                        gain.connect(this.audioCtx.destination);

                        osc.start(now + (idx * 0.1));
                        osc.stop(now + (idx * 0.1) + 0.45);
                    });
                },

                // =============================================================
                // 60FPS AMBIENT PARTICLES & CONFETTI ENGINE (Native Offline Canvas)
                // =============================================================
                initCanvasEngine() {
                    this.canvas = document.getElementById('arena-canvas');
                    if (!this.canvas) return;
                    this.ctx = this.canvas.getContext('2d');

                    const resize = () => {
                        this.canvas.width = window.innerWidth;
                        this.canvas.height = window.innerHeight;
                    };
                    resize();
                    window.addEventListener('resize', resize);

                    // Buat 35 partikel glowing ambient ember (mengambang terus menerus di stage)
                    this.ambientEmbers = [];
                    const isDark = this.theme === 'dark';
                    for (let i = 0; i < 35; i++) {
                        this.ambientEmbers.push({
                            x: Math.random() * this.canvas.width,
                            y: Math.random() * this.canvas.height,
                            radius: Math.random() * 2 + 1,
                            vy: -(Math.random() * 0.4 + 0.2), // melayang ke atas lembut
                            vx: (Math.random() - 0.5) * 0.3,
                            alpha: isDark ? (Math.random() * 0.6 + 0.2) : (Math.random() * 0.5 + 0.25),
                            color: isDark 
                                ? (Math.random() > 0.4 ? 'rgba(245, 158, 11,' : 'rgba(16, 185, 129,')
                                : (Math.random() > 0.4 ? 'rgba(217, 119, 6,' : 'rgba(5, 150, 105,')
                        });
                    }

                    // Loop render animasi 60fps
                    const loop = () => {
                        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

                        // 1. Gambar Ambient Embers
                        const darkCurrent = this.theme === 'dark';
                        this.ambientEmbers.forEach(e => {
                            e.y += e.vy;
                            e.x += e.vx + Math.sin(e.y * 0.01) * 0.2;
                            if (e.y < 0) {
                                e.y = this.canvas.height + 10;
                                e.x = Math.random() * this.canvas.width;
                            }
                            this.ctx.beginPath();
                            this.ctx.arc(e.x, e.y, e.radius, 0, Math.PI * 2);
                            this.ctx.fillStyle = e.color + e.alpha + ')';
                            this.ctx.shadowBlur = darkCurrent ? 8 : 4;
                            this.ctx.shadowColor = e.color + (darkCurrent ? '0.8)' : '0.4)');
                            this.ctx.fill();
                            this.ctx.shadowBlur = 0;
                        });

                        // 2. Gambar Active Confetti Particles (Jika ada)
                        for (let i = this.activeParticles.length - 1; i >= 0; i--) {
                            const p = this.activeParticles[i];
                            p.x += p.vx;
                            p.y += p.vy;
                            p.vy += 0.32; // gravitasi
                            p.rotation += p.rotationSpeed;
                            p.opacity -= 0.008;

                            if (p.opacity > 0) {
                                this.ctx.save();
                                this.ctx.translate(p.x, p.y);
                                this.ctx.rotate((p.rotation * Math.PI) / 180);
                                this.ctx.globalAlpha = Math.max(0, p.opacity);
                                this.ctx.fillStyle = p.color;
                                this.ctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size * 0.6);
                                this.ctx.restore();
                            } else {
                                this.activeParticles.splice(i, 1);
                            }
                        }

                        requestAnimationFrame(loop);
                    };

                    requestAnimationFrame(loop);
                },

                fireConfetti() {
                    if (!this.canvas) return;
                    const colors = ['#F59E0B', '#10B981', '#38BDF8', '#EC4899', '#8B5CF6', '#FCD34D'];

                    for (let i = 0; i < 95; i++) {
                        this.activeParticles.push({
                            x: this.canvas.width / 2,
                            y: this.canvas.height * 0.28,
                            vx: (Math.random() - 0.5) * 18,
                            vy: (Math.random() - 0.8) * 18,
                            size: Math.random() * 8 + 4,
                            color: colors[Math.floor(Math.random() * colors.length)],
                            rotation: Math.random() * 360,
                            rotationSpeed: (Math.random() - 0.5) * 10,
                            opacity: 1
                        });
                    }
                }
            };
        }
    </script>
</body>
</html>
