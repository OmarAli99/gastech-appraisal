<style>
    :root {
        --gastech-blue: #0B3D91;
        --gastech-blue-dark: #072A66;
        --gastech-red: #C8102E;
        --gastech-teal: #0F766E;
        --gastech-gold: #FACC15;
    }

    html,
    body,
    .fi-body {
        font-family: 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif !important;
        font-variant-numeric: tabular-nums;
    }

    /* Brand logo text */
    .gastech-brand-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--gastech-blue);
        letter-spacing: -0.01em;
    }

    .dark .gastech-brand-title {
        color: #7dd3fc;
    }

    .gastech-brand-subtitle {
        font-size: 0.68rem;
        font-weight: 600;
        color: #64748b;
        white-space: nowrap;
    }

    .dark .gastech-brand-subtitle {
        color: #94a3b8;
    }

    /* Executive light-mode canvas contrast */
    body.fi-body:not(.dark) {
        background-color: #f3f6fb;
    }

    /* Refined sidebar styling */
    .fi-sidebar {
        border-inline-end: 1px solid rgba(11, 61, 145, 0.08);
    }

    .fi-sidebar-item-active > a {
        background: linear-gradient(270deg, rgba(11, 61, 145, 0.12), rgba(11, 61, 145, 0.04)) !important;
        border-inline-start: 3px solid var(--gastech-blue);
    }

    .dark .fi-sidebar-item-active > a {
        background: linear-gradient(270deg, rgba(56, 189, 248, 0.18), rgba(56, 189, 248, 0.04)) !important;
        border-inline-start: 3px solid #38bdf8;
    }

    /* Polished cards & elevation */
    .fi-wi-stats-overview-stat,
    .fi-wi-chart,
    .fi-section,
    .fi-ta-ctn {
        border-radius: 1rem !important;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05), 0 6px 20px rgba(11, 61, 145, 0.04) !important;
    }

    .fi-wi-stats-overview-stat {
        border-top: 3px solid rgba(11, 61, 145, 0.22);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .fi-wi-stats-overview-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(11, 61, 145, 0.10) !important;
    }

    /* Equal height chart cards */
    .fi-wi-chart {
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .fi-wi-chart > section {
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .fi-wi-chart canvas {
        height: 280px !important;
        max-height: 280px !important;
    }

    /* Topbar subtle accent */
    .fi-topbar > nav {
        border-bottom: 1px solid rgba(11, 61, 145, 0.08);
    }

    /* Executive Login Page Backdrop & Card */
    .fi-simple-layout {
        background:
            radial-gradient(circle at 15% 20%, rgba(200, 16, 46, 0.12), transparent 40%),
            radial-gradient(circle at 85% 80%, rgba(15, 118, 110, 0.16), transparent 42%),
            linear-gradient(135deg, #072A66 0%, #0B3D91 52%, #134E4A 100%) !important;
    }

    .fi-simple-main {
        border-radius: 1.25rem !important;
        box-shadow: 0 25px 60px rgba(0, 0, 0, 0.28) !important;
        border: 1px solid rgba(255, 255, 255, 0.16);
    }

    .gastech-login-logo-box {
        margin-bottom: 0.75rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border-radius: 0.9rem;
        background-color: #ffffff;
        padding: 1rem 1.25rem;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }

    .gastech-login-divider {
        margin-top: 0.75rem;
        height: 4px;
        width: 5.5rem;
        border-radius: 9999px;
        background: linear-gradient(to left, #0B3D91, #C8102E, #FACC15);
    }

    .fi-simple-header-heading {
        font-weight: 800 !important;
        color: var(--gastech-blue) !important;
    }

    .dark .fi-simple-header-heading {
        color: #e0f2fe !important;
    }

    .fi-simple-header .fi-logo {
        display: none;
    }

    /* Executive Welcome Banner */
    .gastech-welcome-banner {
        position: relative;
        overflow: hidden;
        border-radius: 1.15rem;
        padding: 1.5rem 1.75rem;
        color: #ffffff;
        background: linear-gradient(120deg, #072A66 0%, #0B3D91 58%, #0F766E 100%);
        box-shadow: 0 12px 28px rgba(7, 42, 102, 0.18);
    }

    .gastech-banner-glow-1 {
        position: absolute;
        left: -4rem;
        top: -4rem;
        width: 14rem;
        height: 14rem;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.10);
        filter: blur(32px);
        pointer-events: none;
    }

    .gastech-banner-glow-2 {
        position: absolute;
        bottom: -5rem;
        left: 32%;
        width: 12rem;
        height: 12rem;
        border-radius: 9999px;
        background: rgba(52, 211, 153, 0.18);
        filter: blur(32px);
        pointer-events: none;
    }

    .gastech-banner-content {
        position: relative;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
    }

    .gastech-banner-info {
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }

    .gastech-banner-badges {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .gastech-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        border-radius: 9999px;
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #ffffff;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.22);
    }

    .gastech-pill-active {
        background: rgba(16, 185, 129, 0.24);
        border-color: rgba(110, 231, 183, 0.45);
        color: #ecfdf5;
    }

    .gastech-dot {
        width: 0.45rem;
        height: 0.45rem;
        border-radius: 9999px;
        background-color: #6ee7b7;
        display: inline-block;
    }

    .gastech-banner-title {
        font-size: 1.55rem;
        font-weight: 800;
        line-height: 1.3;
        color: #ffffff;
        margin: 0.15rem 0 0 0;
    }

    .gastech-banner-meta {
        font-size: 0.875rem;
        color: rgba(224, 242, 254, 0.94);
        margin: 0;
    }

    .gastech-banner-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.75rem;
    }

    .gastech-role-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 0.75rem;
        padding: 0.55rem 0.95rem;
        font-size: 0.78rem;
        font-weight: 700;
        color: #ffffff;
        background: rgba(255, 255, 255, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.28);
    }

    .gastech-cta-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        border-radius: 0.75rem;
        padding: 0.55rem 1.05rem;
        font-size: 0.82rem;
        font-weight: 800;
        background-color: #ffffff;
        color: #0B3D91 !important;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(7, 42, 102, 0.2);
        transition: background-color 0.15s ease, transform 0.15s ease;
    }

    .gastech-cta-btn:hover {
        background-color: #eff6ff;
        transform: translateY(-1px);
    }

    /* Crisp table headers in Arabic */
    .fi-ta-header-cell-label {
        font-weight: 700 !important;
    }
</style>
