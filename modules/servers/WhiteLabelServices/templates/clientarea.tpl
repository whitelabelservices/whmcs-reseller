

<div class="vps-client-area" dir="{if $wlsActiveLang == 'arabic'}rtl{else}ltr{/if}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        :root {
            --vps-primary: #6366f1;
            --vps-primary-dark: #4f46e5;
            --vps-success: #10b981;
            --vps-danger: #ef4444;
            --vps-warning: #f59e0b;
            --vps-info: #3b82f6;
            --vps-dark: #1e293b;
            --vps-gray: #64748b;
            --vps-text-muted: #64748b;
            --vps-light: #f8fafc;
            --vps-border: #e2e8f0;
            --vps-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
            --vps-shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
        }

        .sidebar{
            display: none !important;
        }
        
         
        #Primary_Sidebar-Service_Details_Actions-Change_Password,
        a[menuitemname="Change Password"],
        #tabChangepw { display: none !important; }
        
        .vps-client-area {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--vps-light);
            min-height: 100vh;
            padding: 0;
        }
        
        .vps-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
         
        .vps-cancel-request-wrap {
            display: inline-flex;
        }
        .vps-cancel-request-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            font-size: 0.85rem;
            font-weight: 600;
            color: rgba(255,255,255,0.95);
            background: rgba(239, 68, 68, 0.25);
            border: 2px solid rgba(239, 68, 68, 0.5);
            border-radius: 10px;
            text-decoration: none !important;
            transition: all 0.2s;
        }
        .vps-cancel-request-btn:hover {
            background: rgba(239, 68, 68, 0.4);
            border-color: rgba(239, 68, 68, 0.8);
            color: white;
            text-decoration: none !important;
        }
        .vps-cancel-request-received {
            cursor: default;
            opacity: 0.65;
            background: rgba(100, 116, 139, 0.25) !important;
            border-color: rgba(100, 116, 139, 0.4) !important;
            color: rgba(255,255,255,0.85) !important;
        }
        .vps-cancel-request-received:hover {
            background: rgba(100, 116, 139, 0.25) !important;
            border-color: rgba(100, 116, 139, 0.4) !important;
            color: rgba(255,255,255,0.85) !important;
        }
        
         
        .vps-header {
            background: linear-gradient(135deg, var(--vps-primary) 0%, var(--vps-primary-dark) 100%);
            color: white;
            padding: 30px 35px;
            border-radius: 16px;
            margin-bottom: 25px;
            box-shadow: var(--vps-shadow-lg);
            position: relative;
            overflow: hidden;
        }
        
        .vps-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }
        
        .vps-header-content {
            position: relative;
            z-index: 1;
        }
        
        .vps-server-name {
            font-size: 2rem;
            font-weight: 700;
            margin: 0 0 8px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .vps-server-name i {
            font-size: 1.6rem;
            opacity: 0.9;
        }
        
        .vps-server-subtitle {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 20px;
        }
        
        .vps-status-row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .vps-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .vps-status-badge.running {
            background: var(--vps-success);
        }
        
        .vps-status-badge.stopped {
            background: var(--vps-danger);
        }
        
        .vps-status-badge.pending {
            background: var(--vps-warning);
            color: #000;
        }
        
        .vps-status-badge i {
            font-size: 8px;
        }
        
        .vps-uptime-info {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: rgba(255,255,255,0.15);
            border-radius: 8px;
            font-size: 0.9rem;
        }
        
        .vps-uptime-info i {
            opacity: 0.8;
        }
        
         
        .vps-actions-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
        }
        
        .vps-right-actions {
               display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 10px;
    margin-left: auto;
    top: -29px;
    position: relative;
        }
        
        .vps-upgrade-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            flex-direction: row-reverse;
        }
        
        .vps-upgrade-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border: 2px solid rgba(255,255,255,0.35);
            background: rgba(255,255,255,0.12);
            color: white;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none !important;
            cursor: pointer;
            transition: all 0.2s;
            backdrop-filter: blur(10px);
        }
        
        .vps-upgrade-btn:hover {
            background: rgba(255,255,255,0.25);
            border-color: rgba(255,255,255,0.6);
            color: white;
            text-decoration: none !important;
            transform: translateY(-2px);
        }
        
        .vps-upgrade-btn i {
            opacity: 0.95;
        }
        
         
        .vps-power-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .vps-power-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border: 2px solid rgba(255,255,255,0.3);
            background: rgba(255,255,255,0.1);
            color: white;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            backdrop-filter: blur(10px);
        }
        
        .vps-power-btn:hover {
            background: rgba(255,255,255,0.2);
            border-color: rgba(255,255,255,0.5);
            transform: translateY(-2px);
        }
        
        .vps-power-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        .vps-power-btn.btn-success {
            background: rgba(16, 185, 129, 0.3);
            border-color: rgba(16, 185, 129, 0.5);
        }
        
        .vps-power-btn.btn-danger {
            background: rgba(239, 68, 68, 0.3);
            border-color: rgba(239, 68, 68, 0.5);
        }
        
        .vps-power-btn.btn-warning {
            background: rgba(245, 158, 11, 0.3);
            border-color: rgba(245, 158, 11, 0.5);
        }
        
        .vps-power-btn.loading i {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
         
        .vps-tabs {
            display: flex;
            gap: 5px;
            background: white;
            padding: 8px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: var(--vps-shadow);
            overflow-x: auto;
        }
        
        .vps-tab {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border: none;
            background: transparent;
            color: var(--vps-gray);
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
        }
        
        .vps-tab:hover {
            background: var(--vps-light);
            color: var(--vps-dark);
        }
        
        .vps-tab.active {
            background: var(--vps-primary);
            color: white;
        }
        
        .vps-tabs {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            border-radius: 12px;
            padding: 8px;
            margin-bottom: 25px;
            box-shadow: var(--vps-shadow);
        }
        
        .vps-tabs-left {
            display: flex;
            gap: 5px;
        }
        
        .vps-tabs-right {
            display: flex;
            align-items: center;
        }
        
        .vps-sync-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border: none;
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .vps-sync-btn:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .vps-sync-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .vps-sync-btn.syncing i {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
         
        .vps-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: var(--vps-shadow);
            border: 1px solid var(--vps-border);
        }
        
        .vps-card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--vps-light);
        }
        
        .vps-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: white;
        }
        
        .vps-card-icon.icon-server { background: linear-gradient(135deg, #6366f1, #8b5cf6); }
        .vps-card-icon.icon-network { background: linear-gradient(135deg, #3b82f6, #06b6d4); }
        .vps-card-icon.icon-access { background: linear-gradient(135deg, #10b981, #34d399); }
        .vps-card-icon.icon-rebuild { background: linear-gradient(135deg, #f59e0b, #fbbf24); }
        .vps-card-icon.icon-resources { background: linear-gradient(135deg, #ec4899, #f472b6); }
        
        .vps-card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--vps-dark);
            margin: 0;
        }
        
         
        .vps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 20px;
        }
        
        .vps-grid-3 {
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        }
        
         
        .vps-info-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .vps-info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--vps-border);
        }
        
        .vps-info-item:last-child {
            border-bottom: none;
        }
        
        .vps-info-label {
            font-weight: 500;
            color: var(--vps-gray);
            font-size: 0.9rem;
        }
        
        .vps-info-value {
            font-weight: 600;
            color: var(--vps-dark);
            font-family: 'JetBrains Mono', 'Fira Code', monospace;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
         
        .vps-copy-btn {
            padding: 6px 10px;
            background: var(--vps-light);
            border: 1px solid var(--vps-border);
            border-radius: 6px;
            color: var(--vps-gray);
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.8rem;
        }
        
        .vps-copy-btn:hover {
            background: var(--vps-primary);
            color: white;
            border-color: var(--vps-primary);
        }
        
         
        .vps-password-field {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .vps-password-hidden {
            font-family: monospace;
            letter-spacing: 2px;
        }
        
        .vps-password-toggle {
            padding: 4px 8px;
            background: transparent;
            border: none;
            color: var(--vps-gray);
            cursor: pointer;
        }
        
         
        .vps-tab-content {
            display: none;
        }
        
        .vps-tab-content.active {
            display: block;
        }

        /* Luxury Live Performance Telemetry Dashboard */
        .wls-metrics-shell {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .wls-metrics-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            background: #ffffff;
            border: 1px solid var(--vps-border);
            border-radius: 16px;
            padding: 16px 20px;
            box-shadow: 0 4px 18px -10px rgba(15, 23, 42, 0.12);
        }
        .wls-metrics-heading {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .wls-metrics-heading-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            box-shadow: 0 8px 18px -6px rgba(99, 102, 241, 0.55);
            flex-shrink: 0;
        }
        .wls-metrics-heading h3 {
            margin: 0;
            font-size: 1.02rem;
            font-weight: 700;
            color: var(--vps-dark);
        }
        .wls-metrics-heading p {
            margin: 2px 0 0;
            font-size: 0.8rem;
            color: var(--vps-gray);
        }
        .wls-metrics-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .wls-tf-pills {
            display: inline-flex;
            padding: 3px;
            border-radius: 10px;
            background: #f1f5f9;
            border: 1px solid var(--vps-border);
            gap: 2px;
        }
        .wls-tf-pill {
            border: 0;
            background: transparent;
            color: #475569;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 6px 11px;
            border-radius: 7px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .wls-tf-pill:hover { color: #0f172a; }
        .wls-tf-pill.active {
            background: #ffffff;
            color: #4f46e5;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
        }
        .wls-metrics-auto-lbl {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #475569;
            padding: 6px 10px;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid var(--vps-border);
            cursor: pointer;
            margin: 0;
        }
        .wls-metrics-refresh-btn {
            border: 1px solid var(--vps-border);
            background: #ffffff;
            color: #1e293b;
            font-size: 0.79rem;
            font-weight: 600;
            padding: 7px 12px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
        }
        .wls-metrics-refresh-btn:hover {
            border-color: #6366f1;
            color: #4f46e5;
        }
        .wls-metrics-kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 16px;
        }
        .wls-mkpi-card {
            background: #ffffff;
            border: 1px solid var(--vps-border);
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 4px 16px -10px rgba(15, 23, 42, 0.10);
        }
        .wls-mkpi-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
        }
        .wls-mkpi-label {
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .wls-mkpi-pill {
            font-size: 0.71rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #334155;
            font-variant-numeric: tabular-nums;
        }
        .wls-mkpi-val {
            font-size: 1.38rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums;
            line-height: 1.25;
        }
        .wls-mkpi-unit {
            font-size: 0.82rem;
            font-weight: 600;
            color: #64748b;
        }
        .wls-mkpi-bar {
            height: 5px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
            margin: 10px 0 8px;
        }
        .wls-mkpi-bar-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.35s ease;
        }
        .wls-mkpi-sub {
            font-size: 0.75rem;
            color: #64748b;
            font-variant-numeric: tabular-nums;
        }
        .wls-mkpi-sub strong { color: #334155; }
        .wls-metrics-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }
        .wls-chart-card {
            background: #ffffff;
            border: 1px solid var(--vps-border);
            border-radius: 16px;
            padding: 18px;
            box-shadow: 0 6px 20px -12px rgba(15, 23, 42, 0.12);
        }
        .wls-chart-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }
        .wls-chart-title {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            font-weight: 700;
            color: #0f172a;
        }
        .wls-chart-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
        }
        .wls-chart-legend {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-size: 0.75rem;
            color: #64748b;
            font-variant-numeric: tabular-nums;
        }
        .wls-chart-legend strong { color: #1e293b; }
        .wls-chart-canvas-wrap {
            position: relative;
            width: 100%;
            min-height: 195px;
        }
        .wls-chart-tooltip {
            position: absolute;
            pointer-events: none;
            z-index: 20;
            padding: 9px 12px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            backdrop-filter: blur(8px);
            box-shadow: 0 12px 28px -8px rgba(15, 23, 42, 0.45);
            min-width: 155px;
        }
        @media (max-width: 1024px) {
            .wls-metrics-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .wls-metrics-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .wls-metrics-kpis { grid-template-columns: 1fr; }
        }

        /* Luxury Snapshot Manager UI */
        .wls-snap-shell {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .wls-snap-header {
            background: #ffffff;
            border: 1px solid var(--vps-border);
            border-radius: 16px;
            padding: 18px 22px;
            box-shadow: 0 4px 18px -10px rgba(15, 23, 42, 0.12);
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .wls-snap-header-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .wls-snap-quota-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding-top: 12px;
            border-top: 1px solid var(--vps-border);
        }
        .wls-snap-quota-track {
            flex: 1;
            min-width: 180px;
            height: 8px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
        }
        .wls-snap-quota-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #6366f1, #8b5cf6);
            transition: width 0.3s ease;
        }
        .wls-snap-quota-fill.full {
            background: linear-gradient(90deg, #f59e0b, #ef4444);
        }
        .wls-snap-btn-primary {
            border: 0;
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: #ffffff;
            font-size: 0.83rem;
            font-weight: 600;
            padding: 9px 16px;
            border-radius: 10px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            box-shadow: 0 6px 16px -6px rgba(79, 70, 229, 0.55);
            transition: all 0.15s ease;
        }
        .wls-snap-btn-primary:hover { filter: brightness(1.07); transform: translateY(-1px); }
        .wls-snap-btn-primary:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }
        .wls-snap-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .wls-snap-item {
            background: #ffffff;
            border: 1px solid var(--vps-border);
            border-radius: 14px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            box-shadow: 0 4px 14px -10px rgba(15, 23, 42, 0.10);
            transition: border-color 0.15s ease;
        }
        .wls-snap-item:hover { border-color: #c7d2fe; }
        .wls-snap-item-left {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            min-width: 0;
            flex: 1;
        }
        .wls-snap-item-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: #eef2ff;
            color: #4f46e5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.96rem;
            flex-shrink: 0;
        }
        .wls-snap-name {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .wls-snap-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
        }
        .wls-snap-badge-info { background: #eef2ff; color: #4338ca; }
        .wls-snap-badge-ram { background: #ecfdf5; color: #047857; }
        .wls-snap-meta {
            font-size: 0.79rem;
            color: #64748b;
            margin-top: 3px;
        }
        .wls-snap-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .wls-snap-btn-restore {
            border: 1px solid #c7d2fe;
            background: #eef2ff;
            color: #4338ca;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 7px 13px;
            border-radius: 9px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .wls-snap-btn-restore:hover { background: #4f46e5; color: #fff; border-color: #4f46e5; }
        .wls-snap-btn-delete {
            border: 1px solid #fecdd3;
            background: #fff1f2;
            color: #be123c;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 7px 13px;
            border-radius: 9px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .wls-snap-btn-delete:hover { background: #e11d48; color: #fff; border-color: #e11d48; }
        .wls-snap-notice {
            padding: 13px 16px;
            border-radius: 12px;
            font-size: 0.83rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .wls-snap-notice-warn { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
        .wls-snap-notice-info { background: #eef2ff; border: 1px solid #c7d2fe; color: #3730a3; }
        .wls-snap-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            z-index: 10050;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .wls-snap-modal-backdrop.open { display: flex; }
        .wls-snap-modal-box {
            width: 100%;
            max-width: 470px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 24px 60px -16px rgba(15, 23, 42, 0.35);
            overflow: hidden;
        }
        .wls-snap-modal-head {
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .wls-snap-modal-head h4 { margin: 0; font-size: 1rem; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px; }
        .wls-snap-modal-body { padding: 20px; display: flex; flex-direction: column; gap: 14px; }
        .wls-snap-modal-body label { display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 5px; }
        .wls-snap-modal-body input[type="text"] {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 0.88rem;
            color: #0f172a;
        }
        .wls-snap-modal-body input[type="text"]:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.14); }
        .wls-snap-modal-foot {
            padding: 14px 20px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
         
        .vps-interface {
            background: var(--vps-light);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid var(--vps-primary);
        }
        
        .vps-interface-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .vps-interface-name {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--vps-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .vps-interface-badge {
            padding: 4px 10px;
            background: var(--vps-primary);
            color: white;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .vps-ip-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .vps-ip-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 15px;
            background: white;
            border-radius: 8px;
            border: 1px solid var(--vps-border);
        }
        
        .vps-ip-address {
            font-family: 'JetBrains Mono', monospace;
            font-weight: 600;
            color: var(--vps-dark);
        }
        
        .vps-ip-type {
            font-size: 0.75rem;
            padding: 3px 8px;
            border-radius: 4px;
            background: var(--vps-light);
            color: var(--vps-gray);
        }
        
         
        .vps-template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .vps-template-item {
            padding: 20px;
            background: var(--vps-light);
            border: 2px solid var(--vps-border);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }
        
        .vps-template-item:hover {
            border-color: var(--vps-primary);
            background: white;
        }
        
        .vps-template-item.selected {
            border-color: var(--vps-primary);
            background: rgba(99, 102, 241, 0.1);
        }
        
        .vps-template-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .vps-template-name {
            font-weight: 600;
            color: var(--vps-dark);
            margin-bottom: 5px;
        }
        
        .vps-template-version {
            font-size: 0.85rem;
            color: var(--vps-gray);
        }
        
         
        .vps-alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .vps-alert i {
            font-size: 1.2rem;
            margin-top: 2px;
        }
        
        .vps-alert-content h4 {
            margin: 0 0 5px 0;
            font-size: 1rem;
        }
        
        .vps-alert-content p {
            margin: 0;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .vps-alert.alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        
        .vps-alert.alert-warning {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
        }
        
        .vps-alert.alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        
        .vps-alert.alert-info {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }
        
         
        .vps-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .vps-btn-primary {
            background: var(--vps-primary);
            color: white;
        }
        
        .vps-btn-primary:hover {
            background: var(--vps-primary-dark);
            transform: translateY(-2px);
        }
        
        .vps-btn-danger {
            background: var(--vps-danger);
            color: white;
        }
        
        .vps-btn-danger:hover {
            background: #dc2626;
        }
        
        .vps-btn-outline {
            background: transparent;
            border: 2px solid var(--vps-border);
            color: var(--vps-dark);
        }
        
        .vps-btn-outline:hover {
            border-color: var(--vps-primary);
            color: var(--vps-primary);
        }
        
         
        .vps-resource-bar {
            height: 10px;
            background: var(--vps-light);
            border-radius: 5px;
            overflow: hidden;
            margin-top: 8px;
        }
        
        .vps-resource-fill {
            height: 100%;
            border-radius: 5px;
            transition: width 0.3s ease;
        }
        
        .vps-resource-fill.low { background: var(--vps-success); }
        .vps-resource-fill.medium { background: var(--vps-warning); }
        .vps-resource-fill.high { background: var(--vps-danger); }
        
         
        @media (max-width: 768px) {
            .vps-container {
                padding: 10px;
            }
            
            .vps-header {
                padding: 20px;
            }
            
            .vps-server-name {
                font-size: 1.5rem;
            }
            
            .vps-power-controls {
                justify-content: center;
            }
            
            .vps-tabs {
                padding: 5px;
            }
            
            .vps-tab {
                padding: 10px 15px;
                font-size: 0.85rem;
            }
            
            .vps-grid {
                grid-template-columns: 1fr;
            }

            .vps-right-actions {
                top: 0 !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
                width: 100%;
                align-items: flex-start !important;
            }

            .vps-ip-meta-grid {
                grid-template-columns: 1fr !important;
            }
        }

        [dir="rtl"] .vps-right-actions {
            margin-left: 0;
            margin-right: auto;
        }
        
         
        .vps-loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .vps-loading-overlay.active {
            display: flex;
        }
        
        .vps-loading-spinner {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(255,255,255,0.3);
            border-top: 4px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
         
        .vps-refresh-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 56px;
            height: 56px;
            background: var(--vps-primary);
            color: white;
            border: none;
            border-radius: 50%;
            font-size: 1.2rem;
            cursor: pointer;
            box-shadow: var(--vps-shadow-lg);
            transition: all 0.3s;
            z-index: 100;
        }
        
        .vps-refresh-btn:hover {
            background: var(--vps-primary-dark);
            transform: translateY(-3px);
        }
        
         
        .vps-resource-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        @media (max-width: 1100px) {
            .vps-resource-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 15px;
            }
        }
        
        @media (max-width: 768px) {
            .vps-resource-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .vps-resource-card {
            background: white;
            border-radius: 16px;
            padding: 18px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid rgba(255,255,255,0.8);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            min-width: 0;
        }
        
        .vps-resource-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            border-radius: 20px 20px 0 0;
        }
        
        .vps-resource-card.card-cpu::before { background: linear-gradient(90deg, #6366f1, #8b5cf6); }
        .vps-resource-card.card-ram::before { background: linear-gradient(90deg, #10b981, #34d399); }
        .vps-resource-card.card-disk::before { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
        .vps-resource-card.card-os::before { background: linear-gradient(90deg, #3b82f6, #60a5fa); }
        
        .vps-resource-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.12);
        }
        
        .vps-resource-card-content {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .vps-resource-ring {
            position: relative;
            width: 60px;
            height: 60px;
            flex-shrink: 0;
        }
        
        .vps-resource-ring svg {
            transform: rotate(-90deg);
            width: 60px;
            height: 60px;
        }
        
        .vps-resource-ring .ring-bg {
            fill: none;
            stroke: #e2e8f0;
            stroke-width: 8;
        }
        
        .vps-resource-ring .ring-fill {
            fill: none;
            stroke-width: 8;
            stroke-linecap: round;
            transition: stroke-dashoffset 1s ease-out;
        }
        
        .vps-resource-ring .ring-fill.cpu { stroke: url(#gradient-cpu); }
        .vps-resource-ring .ring-fill.ram { stroke: url(#gradient-ram); }
        .vps-resource-ring .ring-fill.disk { stroke: url(#gradient-disk); }
        
        .vps-resource-ring-icon {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 1.2rem;
            color: var(--vps-gray);
        }
        
        .vps-resource-ring-icon.cpu { color: #6366f1; }
        .vps-resource-ring-icon.ram { color: #10b981; }
        .vps-resource-ring-icon.disk { color: #f59e0b; }
        .vps-resource-ring-icon.os { color: #3b82f6; }
        
        .vps-resource-info {
            flex: 1;
            min-width: 0;
            overflow: hidden;
        }
        
        .vps-resource-label {
            font-size: 0.75rem;
            color: var(--vps-gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .vps-resource-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--vps-dark);
            line-height: 1;
        }
        
        .vps-resource-value span {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--vps-gray);
            margin-left: 4px;
        }
        
        .vps-resource-subtitle {
            font-size: 0.8rem;
            color: var(--vps-gray);
            margin-top: 5px;
        }
        
         
        .vps-quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .vps-stat-item {
            background: white;
            border-radius: 14px;
            padding: 18px 22px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            border: 1px solid var(--vps-border);
            transition: all 0.2s;
        }
        
        .vps-stat-item:hover {
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .vps-stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        
        .vps-stat-icon.ip { background: linear-gradient(135deg, #dbeafe, #bfdbfe); color: #2563eb; }
        .vps-stat-icon.ssh { background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #059669; }
        .vps-stat-icon.vmid { background: linear-gradient(135deg, #fce7f3, #fbcfe8); color: #db2777; }
        .vps-stat-icon.uptime { background: linear-gradient(135deg, #fef3c7, #fde68a); color: #d97706; }
        
        .vps-stat-content {
            flex: 1;
            min-width: 0;
        }
        
        .vps-stat-label {
            font-size: 0.75rem;
            color: var(--vps-gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        
        .vps-stat-value {
            font-size: 1rem;
            font-weight: 600;
            color: var(--vps-dark);
            font-family: 'JetBrains Mono', 'Fira Code', monospace;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .vps-stat-copy {
            padding: 8px;
            background: var(--vps-light);
            border: none;
            border-radius: 8px;
            color: var(--vps-gray);
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }
        
        .vps-stat-copy:hover {
            background: var(--vps-primary);
            color: white;
        }
        
        .vps-stat-copy.copied::after {
            content: 'Copied';
            position: absolute;
            top: -26px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(15,23,42,0.95);
            color: #e2e8f0;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(15,23,42,0.5);
            z-index: 10;
        }
        
        .vps-stat-copy.copied::before {
            content: '';
            position: absolute;
            top: -6px;
            left: 50%;
            transform: translateX(-50%);
            border-width: 4px;
            border-style: solid;
            border-color: rgba(15,23,42,0.95) transparent transparent transparent;
        }
        
         
        .vps-access-card {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border-radius: 20px;
            padding: 28px;
            color: white;
            margin-bottom: 25px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.2);
        }
        
        .vps-access-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .vps-access-header i {
            font-size: 1.4rem;
            color: #10b981;
        }
        
        .vps-access-header h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
        }
        
        .vps-access-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .vps-access-item {
            background: rgba(255,255,255,0.05);
            border-radius: 12px;
            padding: 16px 20px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .vps-access-item-label {
            font-size: 0.75rem;
            color: rgba(255,255,255,0.6);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        
        .vps-access-item-value {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        
        .vps-access-item-value code {
            font-family: 'JetBrains Mono', 'Fira Code', monospace;
            font-size: 1rem;
            color: #10b981;
            background: rgba(16, 185, 129, 0.1);
            padding: 8px 14px;
            border-radius: 8px;
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .vps-access-item-value .password-mask {
            color: #f59e0b;
            background: rgba(245, 158, 11, 0.1);
        }
        
        .vps-access-btn {
            padding: 8px 12px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 8px;
            color: white;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.85rem;
            position: relative;
        }
        
        .vps-access-btn:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .vps-access-btn.copied::after {
            content: 'Copied';
            position: absolute;
            top: -26px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(15,23,42,0.95);
            color: #e2e8f0;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(15,23,42,0.5);
            z-index: 10;
        }
        
        .vps-access-btn.copied::before {
            content: '';
            position: absolute;
            top: -6px;
            left: 50%;
            transform: translateX(-50%);
            border-width: 4px;
            border-style: solid;
            border-color: rgba(15,23,42,0.95) transparent transparent transparent;
        }
        
        .vps-ssh-command {
            background: rgba(0,0,0,0.3);
            border-radius: 12px;
            padding: 16px 20px;
            margin-top: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid rgba(255,255,255,0.05);
        }
        
        .vps-ssh-command i {
            font-size: 1.3rem;
            color: #60a5fa;
        }
        
        .vps-ssh-command code {
            flex: 1;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.95rem;
            color: #a5f3fc;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
         
        .vps-os-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-radius: 16px;
            padding: 20px 24px;
            margin-bottom: 25px;
            border: 1px solid var(--vps-border);
            gap: 20px;
        }
        
        .vps-os-banner-content {
            display: flex;
            align-items: center;
            gap: 16px;
            flex: 1;
        }
        
        .vps-os-banner-icon {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            flex-shrink: 0;
        }
        
        .vps-os-banner-icon.linux {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #b45309;
        }
        
        .vps-os-banner-icon.windows {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #1d4ed8;
        }
        
        .vps-os-banner-info h4 {
            margin: 0 0 4px 0;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--vps-dark);
        }
        
        .vps-os-banner-info .os-type {
            font-size: 0.85rem;
            color: var(--vps-gray);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .vps-os-banner-info .os-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .vps-os-banner-info .os-badge.linux {
            background: #fef3c7;
            color: #b45309;
        }
        
        .vps-os-banner-info .os-badge.windows {
            background: #dbeafe;
            color: #1d4ed8;
        }
        
        .vps-os-banner-rebuild {
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--vps-primary), var(--vps-primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .vps-os-banner-rebuild:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);
            color: white;
        }
        
        @media (max-width: 640px) {
            .vps-os-banner {
                flex-direction: column;
                text-align: center;
            }
            .vps-os-banner-content {
                flex-direction: column;
            }
        }
        
         
        .vps-os-family-card {
            background: white;
            border: 2px solid var(--vps-border);
            border-radius: 12px;
            padding: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .vps-os-family-card:hover {
            border-color: var(--vps-primary);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.15);
            transform: translateY(-2px);
        }
        
        .vps-os-family-card.selected {
            border-color: var(--vps-primary);
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.05), rgba(16, 185, 129, 0.02));
        }
        
        .vps-os-family-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .vps-os-family-info {
            flex: 1;
            min-width: 0;
        }
        
        .vps-os-family-name {
            font-weight: 600;
            font-size: 1rem;
            color: var(--vps-dark);
            margin-bottom: 6px;
        }
        
        .vps-os-version-select {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid var(--vps-border);
            border-radius: 6px;
            font-size: 0.85rem;
            color: var(--vps-gray);
            background: white;
            cursor: pointer;
            transition: border-color 0.2s;
        }
        
        .vps-os-version-select:focus {
            outline: none;
            border-color: var(--vps-primary);
        }
        
        .vps-os-family-check {
            position: absolute;
            top: 8px;
            right: 8px;
            color: var(--vps-primary);
            font-size: 1.2rem;
            opacity: 0;
            transition: opacity 0.2s;
        }
        
        .vps-os-family-card.selected .vps-os-family-check {
            opacity: 1;
        }
        
         
        .vps-loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(3px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9998;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .vps-loading-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        .vps-loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid rgba(255, 255, 255, 0.3);
            border-top-color: var(--vps-primary);
            border-radius: 50%;
            animation: loadingSpin 1s linear infinite;
        }
        
        @keyframes loadingSpin {
            to { transform: rotate(360deg); }
        }
        
         
        .vps-op-banner {
            display: none;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid rgba(245, 158, 11, 0.45);
            border-radius: 14px;
            padding: 18px 22px 22px 22px;
            margin-bottom: 20px;
            color: #f8fafc;
            box-shadow: 0 10px 25px -8px rgba(15, 23, 42, 0.35);
        }
        .vps-op-banner.active {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .vps-op-banner-left {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            flex: 1 1 320px;
            min-width: 0;
        }
        .vps-op-banner-spinner {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border: 3px solid rgba(245, 158, 11, 0.25);
            border-top-color: #f59e0b;
            border-radius: 50%;
            animation: lockSpin 0.9s linear infinite;
            margin-top: 2px;
        }
        @keyframes lockSpin {
            to { transform: rotate(360deg); }
        }
        .vps-op-banner-title-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-bottom: 4px;
        }
        .vps-op-banner-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #ffffff;
        }
        .vps-op-banner-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(245, 158, 11, 0.16);
            border: 1px solid rgba(245, 158, 11, 0.4);
            color: #fcd34d;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .vps-op-banner-pill .status-dot {
            width: 8px;
            height: 8px;
            background: #f59e0b;
            border-radius: 50%;
            animation: pulse 1.5s infinite;
        }
        .vps-op-banner-elapsed {
            font-size: 0.78rem;
            color: #94a3b8;
            font-variant-numeric: tabular-nums;
        }
        .vps-op-banner-desc {
            font-size: 0.87rem;
            color: #cbd5e1;
            line-height: 1.45;
            margin: 0;
        }
        .vps-op-banner-warning {
            display: none;
            margin-top: 8px;
            font-size: 0.82rem;
            color: #fca5a5;
        }
        .vps-op-banner-warning.active {
            display: block;
        }
        .vps-op-banner-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .vps-op-banner-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.08);
            color: #f8fafc;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .vps-op-banner-btn:hover:not(:disabled) {
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.35);
        }
        .vps-op-banner-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .vps-op-banner-btn-primary {
            background: #f59e0b;
            border-color: #f59e0b;
            color: #0f172a;
        }
        .vps-op-banner-btn-primary:hover:not(:disabled) {
            background: #fbbf24;
            border-color: #fbbf24;
        }
        .vps-op-banner-progress {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 3px;
            background: rgba(255, 255, 255, 0.08);
            overflow: hidden;
        }
        .vps-op-banner-progress-bar {
            width: 35%;
            height: 100%;
            background: linear-gradient(90deg, transparent, #f59e0b, #fbbf24, transparent);
            animation: wlsOpSlide 1.8s ease-in-out infinite;
        }
        @keyframes wlsOpSlide {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(350%); }
        }
        .vps-op-disabled {
            opacity: 0.45 !important;
            pointer-events: none !important;
            cursor: not-allowed !important;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(40px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.8); }
        }
        
         
        .vps-hostname-edit-btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            font-size: 0.5em;
            cursor: pointer;
            padding: 6px 10px;
            margin-left: 12px;
            border-radius: 8px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .vps-hostname-edit-btn:hover {
            background: rgba(124, 58, 237, 0.8);
            border-color: var(--vps-primary);
            color: white;
            transform: scale(1.1);
        }
        
         
        .vps-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .vps-modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        .vps-modal {
            background: #ffffff;
            border-radius: 16px;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
            transform: scale(0.9) translateY(20px);
            transition: transform 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        
        .vps-modal-overlay.active .vps-modal {
            transform: scale(1) translateY(0);
        }
        
        .vps-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 25px;
            border-bottom: 1px solid #e5e7eb;
            background: #f8fafc;
            border-radius: 16px 16px 0 0;
        }
        
        .vps-modal-header h3 {
            margin: 0;
            font-size: 1.2rem;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .vps-modal-header h3 i {
            color: var(--vps-primary);
        }
        
        .vps-modal-close {
            background: transparent;
            border: none;
            color: #64748b;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 5px 8px;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        
        .vps-modal-close:hover {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }
        
        .vps-modal-body {
            padding: 25px;
        }
        
        .vps-form-group {
            margin-bottom: 15px;
        }
        
        .vps-form-group label {
            display: block;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        
        .vps-form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            color: #1e293b;
            background: #f8fafc;
            transition: all 0.2s ease;
        }
        
        .vps-form-control:focus {
            outline: none;
            border-color: var(--vps-primary);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
            background: #ffffff;
        }
        
        .vps-form-help {
            display: block;
            margin-top: 8px;
            font-size: 0.8rem;
            color: #64748b;
        }
        
        .vps-modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding: 20px 25px;
            border-top: 1px solid var(--vps-border);
            background: rgba(0, 0, 0, 0.02);
            border-radius: 0 0 16px 16px;
        }
        
        .vps-btn-primary {
            background: linear-gradient(135deg, var(--vps-primary), #8b5cf6);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }
        
        .vps-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(124, 58, 237, 0.3);
        }
        
        .vps-btn-outline {
            background: transparent;
            color: var(--vps-gray);
            border: 2px solid var(--vps-border);
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }
        
        .vps-btn-outline:hover {
            border-color: var(--vps-gray);
            background: rgba(0, 0, 0, 0.03);
        }
        
        .vps-btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 1rem;
            transition: all 0.2s ease;
        }
        
        .vps-btn-danger:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(239, 68, 68, 0.4);
            background: linear-gradient(135deg, #f87171, #ef4444);
        }
        
        .vps-btn:disabled,
        .vps-btn-danger:disabled,
        .vps-btn-primary:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
            background: #94a3b8 !important;
            border-color: #94a3b8 !important;
            pointer-events: none;
        }

        /* State cards (Pending / Provisioning / Suspended / Terminated) */
        .vps-state-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: var(--vps-shadow-lg);
            border: 1px solid var(--vps-border);
            overflow: hidden;
        }
        .vps-state-hero {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: #ffffff;
            padding: 24px 28px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
        }
        .vps-state-hero-info h2 {
            margin: 0 0 6px 0;
            font-size: 1.45rem;
            font-weight: 700;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .vps-state-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 0.84rem;
            color: #cbd5e1;
        }
        .vps-state-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.12);
            padding: 4px 10px;
            border-radius: 20px;
            color: #f1f5f9;
        }
        .vps-state-body {
            padding: 28px;
        }
        .vps-state-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 22px;
        }

        /* 4-step provisioning progress tracker */
        .vps-prov-steps {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin: 24px 0 18px 0;
        }
        .vps-prov-step {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px 14px;
            text-align: center;
            transition: all 0.25s ease;
        }
        .vps-prov-step-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            margin: 0 auto 10px auto;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e2e8f0;
            color: #64748b;
            font-size: 0.95rem;
        }
        .vps-prov-step-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #475569;
        }
        .vps-prov-step.done {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }
        .vps-prov-step.done .vps-prov-step-icon {
            background: #10b981;
            color: #ffffff;
        }
        .vps-prov-step.done .vps-prov-step-label {
            color: #065f46;
        }
        .vps-prov-step.active {
            background: #eef2ff;
            border-color: #a5b4fc;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.14);
        }
        .vps-prov-step.active .vps-prov-step-icon {
            background: #6366f1;
            color: #ffffff;
        }
        .vps-prov-step.active .vps-prov-step-label {
            color: #3730a3;
        }

        /* Responsive grids */
        .vps-quick-stats-3 {
            grid-template-columns: repeat(3, 1fr);
        }
        .vps-disk-meta-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }
        .vps-loc-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.14);
            color: #f8fafc;
            font-size: 0.8rem;
            font-weight: 500;
        }
        @media (max-width: 900px) {
            .vps-prov-steps {
                grid-template-columns: repeat(2, 1fr);
            }
            .vps-disk-meta-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 768px) {
            .vps-quick-stats-3 {
                grid-template-columns: 1fr !important;
            }
            .vps-rdns-item {
                flex-direction: column;
                align-items: stretch !important;
            }
        }
        @media (max-width: 520px) {
            .vps-prov-steps {
                grid-template-columns: 1fr;
            }
        }
    </style>

     
    <div class="vps-loading-overlay" id="loadingOverlay">
        <div class="vps-loading-spinner"></div>
    </div>
     
    <div class="vps-modal-overlay" id="powerConfirmModal">
        <div class="vps-modal" style="max-width: 420px;">
            <div class="vps-modal-header">
                <h3><i class="fas fa-exclamation-triangle" style="color: #f59e0b;"></i> <span id="power-confirm-title" data-lang="confirm_action">{$wlsLang.confirm_action|default:'Are you sure?'|escape:'html'}</span></h3>
                <button class="vps-modal-close" onclick="closePowerConfirmModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="vps-modal-body">
                <p id="power-confirm-message" style="margin: 0; color: var(--vps-text-muted); line-height: 1.6;"></p>
            </div>
            <div class="vps-modal-footer">
                <button class="vps-btn vps-btn-outline" onclick="closePowerConfirmModal()">
                    <i class="fas fa-times"></i> <span data-lang="cancel">{$wlsLang.cancel|default:'Cancel'|escape:'html'}</span>
                </button>
                <button class="vps-btn vps-btn-danger" id="power-confirm-btn" onclick="confirmPowerAction()">
                    <i class="fas fa-check"></i> <span data-lang="confirm">{$wlsLang.confirm|default:'Confirm'|escape:'html'}</span>
                </button>
            </div>
        </div>
    </div>

     
    <div class="vps-modal-overlay" id="hostnameModal">
        <div class="vps-modal">
            <div class="vps-modal-header">
                <h3><i class="fas fa-edit"></i> <span data-lang="edit_hostname">{$wlsLang.edit_hostname|default:'Edit Hostname'|escape:'html'}</span></h3>
                <button class="vps-modal-close" onclick="closeHostnameModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="vps-modal-body">
                <div class="vps-form-group">
                    <label for="hostname-input" data-lang="hostname">{$wlsLang.hostname|default:'Hostname'|escape:'html'}</label>
                    <input type="text" id="hostname-input" class="vps-form-control" placeholder="Enter hostname...">
                    <small class="vps-form-help" data-lang="hostname_help">{$wlsLang.hostname_help|default:'The hostname will be set on your server. Use only letters, numbers, and hyphens.'|escape:'html'}</small>
                </div>
            </div>
            <div class="vps-modal-footer">
                <button class="vps-btn vps-btn-outline" onclick="closeHostnameModal()">
                    <i class="fas fa-times"></i> <span data-lang="cancel">{$wlsLang.cancel|default:'Cancel'|escape:'html'}</span>
                </button>
                <button class="vps-btn vps-btn-primary" onclick="saveHostname()">
                    <i class="fas fa-save"></i> <span data-lang="save">{$wlsLang.save|default:'Save'|escape:'html'}</span>
                </button>
            </div>
        </div>
    </div>

    <div class="vps-container">
        {if !empty($wlsClientBanners)}
            {foreach from=$wlsClientBanners item=wBanner}
            <div class="vps-alert alert-{if $wBanner.severity == 'danger'}danger{elseif $wBanner.severity == 'warning'}warning{elseif $wBanner.severity == 'success'}success{else}info{/if}" style="margin-bottom:14px;">
                <i class="fas {if $wBanner.severity == 'danger'}fa-exclamation-circle{elseif $wBanner.severity == 'warning'}fa-exclamation-triangle{elseif $wBanner.severity == 'success'}fa-check-circle{else}fa-bullhorn{/if}"></i>
                <div class="vps-alert-content">
                    <h4>{$wBanner.title|escape:'html'}</h4>
                    <p>{$wBanner.message|escape:'html'}</p>
                </div>
            </div>
            {/foreach}
        {/if}
         
        {if $serviceStatus == 'Terminated' || $serviceStatus == 'Cancelled'}
            <div class="vps-state-card">
                <div class="vps-state-hero">
                    <div class="vps-state-hero-info">
                        <h2>
                            <i class="fas fa-server"></i>
                            <span>{$domain|default:$productName|default:'VPS Server'|escape:'html'}</span>
                        </h2>
                        <div class="vps-state-meta">
                            {if $productName}<span class="vps-state-pill"><i class="fas fa-box"></i> {$productName|escape:'html'}</span>{/if}
                            <span class="vps-state-pill">#{$serviceid|escape:'html'}</span>
                            {if $locationMeta.short}<span class="vps-state-pill" style="display:inline-flex;align-items:center;gap:6px;">{$locationMeta.flag_svg nofilter} {$locationMeta.short|escape:'html'}</span>{/if}
                        </div>
                    </div>
                </div>
                <div class="vps-state-body">
                    <div class="vps-alert alert-danger" style="margin-bottom:0;">
                        <i class="fas fa-times-circle"></i>
                        <div class="vps-alert-content">
                            <h4 data-lang="service_terminated">{$wlsLang.service_terminated|default:'Service Terminated'|escape:'html'}</h4>
                            <p data-lang="service_terminated_desc">{$wlsLang.service_terminated_desc|default:'This VPS service has been terminated. Please contact support to reactivate.'|escape:'html'}</p>
                        </div>
                    </div>
                    <div class="vps-state-actions">
                        <a href="{$WEB_ROOT}/submitticket.php" class="vps-btn vps-btn-primary" style="text-decoration:none;">
                            <i class="fas fa-life-ring"></i> <span data-lang="contact_support">{$wlsLang.contact_support|default:'Contact Support'|escape:'html'}</span>
                        </a>
                        <a href="{$WEB_ROOT}/cart.php" class="vps-btn vps-btn-outline" style="text-decoration:none;">
                            <i class="fas fa-plus-circle"></i> <span data-lang="order_new_server">{$wlsLang.order_new_server|default:'Order New Server'|escape:'html'}</span>
                        </a>
                    </div>
                </div>
            </div>
        {elseif $serviceStatus == 'Suspended'}
            <div class="vps-state-card">
                <div class="vps-state-hero">
                    <div class="vps-state-hero-info">
                        <h2>
                            <i class="fas fa-server"></i>
                            <span>{$domain|default:$productName|default:'VPS Server'|escape:'html'}</span>
                        </h2>
                        <div class="vps-state-meta">
                            {if $productName}<span class="vps-state-pill"><i class="fas fa-box"></i> {$productName|escape:'html'}</span>{/if}
                            <span class="vps-state-pill">#{$serviceid|escape:'html'}</span>
                            {if $locationMeta.short}<span class="vps-state-pill" style="display:inline-flex;align-items:center;gap:6px;">{$locationMeta.flag_svg nofilter} {$locationMeta.short|escape:'html'}</span>{/if}
                        </div>
                    </div>
                </div>
                <div class="vps-state-body">
                    <div class="vps-alert alert-warning" style="margin-bottom:0;">
                        <i class="fas fa-pause-circle"></i>
                        <div class="vps-alert-content">
                            <h4 data-lang="service_suspended">{$wlsLang.service_suspended|default:'Service Suspended'|escape:'html'}</h4>
                            <p data-lang="service_suspended_desc">{$wlsLang.service_suspended_desc|default:'This VPS service has been suspended. Please check your payment status.'|escape:'html'}</p>
                        </div>
                    </div>
                    <div class="vps-state-actions">
                        <a href="{$WEB_ROOT}/clientarea.php?action=invoices" class="vps-btn vps-btn-primary" style="text-decoration:none;">
                            <i class="fas fa-file-invoice-dollar"></i> <span data-lang="my_invoices">{$wlsLang.my_invoices|default:'My Invoices'|escape:'html'}</span>
                        </a>
                        <a href="{$WEB_ROOT}/submitticket.php" class="vps-btn vps-btn-outline" style="text-decoration:none;">
                            <i class="fas fa-life-ring"></i> <span data-lang="contact_support">{$wlsLang.contact_support|default:'Contact Support'|escape:'html'}</span>
                        </a>
                    </div>
                </div>
            </div>
        {elseif $serviceStatus == 'Pending' || !$showVMDetails}
            <div class="vps-state-card">
                <div class="vps-state-hero">
                    <div class="vps-state-hero-info">
                        <h2>
                            <i class="fas {if $unpaidInvoiceId > 0}fa-file-invoice-dollar{else}fa-hourglass-half{/if}"></i>
                            <span data-lang="{if $unpaidInvoiceId > 0}awaiting_payment{else}order_processing{/if}">{if $unpaidInvoiceId > 0}{$wlsLang.awaiting_payment|default:'Awaiting Payment'|escape:'html'}{else}{$wlsLang.order_processing|default:'Order Processing'|escape:'html'}{/if}</span>
                        </h2>
                        <div class="vps-state-meta">
                            {if $productName}<span class="vps-state-pill"><i class="fas fa-box"></i> {$productName|escape:'html'}</span>{/if}
                            {if $domain}<span class="vps-state-pill"><i class="fas fa-globe"></i> {$domain|escape:'html'}</span>{/if}
                            <span class="vps-state-pill">#{$serviceid|escape:'html'}</span>
                            {if $locationMeta.short}<span class="vps-state-pill" style="display:inline-flex;align-items:center;gap:6px;">{$locationMeta.flag_svg nofilter} {$locationMeta.short|escape:'html'}</span>{/if}
                        </div>
                    </div>
                </div>
                <div class="vps-state-body">
                    {if $unpaidInvoiceId > 0}
                        <div class="vps-alert alert-warning" style="margin-bottom:0;">
                            <i class="fas fa-exclamation-circle"></i>
                            <div class="vps-alert-content">
                                <h4 data-lang="awaiting_payment">{$wlsLang.awaiting_payment|default:'Awaiting Payment'|escape:'html'}</h4>
                                <p data-lang="awaiting_payment_desc">{$wlsLang.awaiting_payment_desc|default:'Your order has an unpaid invoice. Your server will be provisioned automatically as soon as payment is confirmed.'|escape:'html'}</p>
                            </div>
                        </div>
                        <div class="vps-state-actions">
                            <a href="{$WEB_ROOT}/viewinvoice.php?id={$unpaidInvoiceId|escape:'url'}" class="vps-btn vps-btn-primary" style="text-decoration:none;">
                                <i class="fas fa-credit-card"></i> <span data-lang="pay_invoice">{$wlsLang.pay_invoice|default:'Pay Invoice'|escape:'html'}</span> (#{$unpaidInvoiceId|escape:'html'})
                            </a>
                            <a href="{$WEB_ROOT}/submitticket.php" class="vps-btn vps-btn-outline" style="text-decoration:none;">
                                <i class="fas fa-life-ring"></i> <span data-lang="contact_support">{$wlsLang.contact_support|default:'Contact Support'|escape:'html'}</span>
                            </a>
                        </div>
                    {else}
                        <div class="vps-alert alert-info" style="margin-bottom:0;">
                            <i class="fas fa-cog fa-spin"></i>
                            <div class="vps-alert-content">
                                <h4 data-lang="preparing_vps">{$wlsLang.preparing_vps|default:'Preparing Your VPS'|escape:'html'}</h4>
                                <p data-lang="preparing_vps_desc">{$wlsLang.preparing_vps_desc|default:'Your server is being provisioned automatically. This page updates live and will open your control panel as soon as setup completes.'|escape:'html'}</p>
                            </div>
                        </div>

                        <div class="vps-prov-steps" id="provStepsTracker" data-stage="{$provisioningStage|default:'queued'|escape:'html'}">
                            <div class="vps-prov-step done" data-step="1">
                                <div class="vps-prov-step-icon"><i class="fas fa-check"></i></div>
                                <div class="vps-prov-step-label" data-lang="prov_step_1">{$wlsLang.prov_step_1|default:'Order Received'|escape:'html'}</div>
                            </div>
                            <div class="vps-prov-step {if $provisioningStage == 'allocating'}active{elseif $provisioningStage == 'installing' || $provisioningStage == 'ready'}done{/if}" data-step="2">
                                <div class="vps-prov-step-icon"><i class="fas {if $provisioningStage == 'installing' || $provisioningStage == 'ready'}fa-check{else}fa-server{/if}"></i></div>
                                <div class="vps-prov-step-label" data-lang="prov_step_2">{$wlsLang.prov_step_2|default:'Server Allocation'|escape:'html'}</div>
                            </div>
                            <div class="vps-prov-step {if $provisioningStage == 'installing'}active{elseif $provisioningStage == 'ready'}done{/if}" data-step="3">
                                <div class="vps-prov-step-icon"><i class="fas {if $provisioningStage == 'ready'}fa-check{else}fa-compact-disc{/if}"></i></div>
                                <div class="vps-prov-step-label" data-lang="prov_step_3">{$wlsLang.prov_step_3|default:'OS &amp; Network Setup'|escape:'html'}</div>
                            </div>
                            <div class="vps-prov-step {if $provisioningStage == 'ready'}done{/if}" data-step="4">
                                <div class="vps-prov-step-icon"><i class="fas fa-rocket"></i></div>
                                <div class="vps-prov-step-label" data-lang="prov_step_4">{$wlsLang.prov_step_4|default:'Ready to Use'|escape:'html'}</div>
                            </div>
                        </div>

                        <p style="font-size:0.84rem;color:#64748b;margin:0 0 4px 0;">
                            <i class="fas fa-clock"></i>
                            <span data-lang="prov_queue_note">{$wlsLang.prov_queue_note|default:'During peak demand, datacenter provisioning queues may take slightly longer. Your order is actively tracked automatically.'|escape:'html'}</span>
                        </p>

                        <div class="vps-state-actions">
                            <button type="button" class="vps-btn vps-btn-primary" id="btnCheckProvStatus" onclick="pollProvisioningStatus(true)">
                                <i class="fas fa-sync-alt"></i> <span data-lang="check_status">{$wlsLang.check_status|default:'Check Status'|escape:'html'}</span>
                            </button>
                            <a href="{$WEB_ROOT}/submitticket.php" class="vps-btn vps-btn-outline" style="text-decoration:none;">
                                <i class="fas fa-life-ring"></i> <span data-lang="contact_support">{$wlsLang.contact_support|default:'Contact Support'|escape:'html'}</span>
                            </a>
                        </div>
                    {/if}
                </div>
            </div>
        {else}
             
            
             
            <div class="vps-header">
                <div class="vps-header-content">
                    <h1 class="vps-server-name">
                        <i class="fas fa-server"></i>
                        <span id="server-hostname-display">{$vmInfo.label|default:$domain|default:'VPS Server'|escape:'html'}</span>
                        <button class="vps-hostname-edit-btn" onclick="openHostnameModal()" title="Edit Hostname">
                            <i class="fas fa-pencil-alt"></i>
                        </button>
                    </h1>
                    <p class="vps-server-subtitle" style="display:flex;align-items:center;flex-wrap:wrap;gap:8px;">
                        <span>VM #{$vmInfo.vm_id|default:'N/A'|escape:'html'}</span>
                        <span>&bull;</span>
                        <span>{$vmInfo.template|default:'Linux'|escape:'html'}</span>
                        {if $vmInfo.location_short}
                        <span class="vps-loc-badge" style="display:inline-flex;align-items:center;gap:6px;">{$vmInfo.location_flag_svg nofilter} {$vmInfo.location_short|escape:'html'}</span>
                        {/if}
                    </p>
                    
                    <div class="vps-status-row">
                        <span class="vps-status-badge {if $vmInfo.vm_status == 'running'}running{elseif $vmInfo.vm_status == 'stopped'}stopped{else}pending{/if}">
                            <i class="fas fa-circle"></i>
                            {assign var="wlsRawStatus" value=$vmInfo.vm_status|default:'unknown'}
                            {assign var="wlsStatusKey" value="status_`$wlsRawStatus`"}
                            <span data-lang="{$wlsStatusKey|escape:'html'}">{if isset($wlsLang[$wlsStatusKey])}{$wlsLang[$wlsStatusKey]|escape:'html'}{else}{$wlsRawStatus|capitalize|escape:'html'}{/if}</span>
                        </span>
                        
                        {if $vmInfo.vm_status == 'running' && $vmInfo.uptime}
                        <div class="vps-uptime-info">
                            <i class="fas fa-clock"></i>
                            <span data-lang="uptime">{$wlsLang.uptime|default:'Uptime:'|escape:'html'}</span>
                            <span id="uptime-display">{$vmInfo.uptime|escape:'html'}</span>
                        </div>
                        {/if}
                    </div>
                    
                     
                    <div class="vps-actions-row">
                    {if !$isVMLocked}
                        <div class="vps-power-controls">
                            {if $vmInfo.vm_status == 'running'}
                                <button class="vps-power-btn btn-danger" onclick="vmAction('stop')" data-action="stop">
                                    <i class="fas fa-stop"></i>
                                    <span data-lang="power_off">{$wlsLang.power_off|default:'Power Off'|escape:'html'}</span>
                                </button>
                                <button class="vps-power-btn btn-warning" onclick="vmAction('reboot')" data-action="reboot">
                                    <i class="fas fa-sync"></i>
                                    <span data-lang="reboot">{$wlsLang.reboot|default:'Reboot'|escape:'html'}</span>
                                </button>
                                <button class="vps-power-btn" onclick="vmAction('shutdown')" data-action="shutdown">
                                    <i class="fas fa-power-off"></i>
                                    <span data-lang="shutdown">{$wlsLang.shutdown|default:'Shutdown'|escape:'html'}</span>
                                </button>
                                <button class="vps-power-btn" onclick="vmAction('reset')" data-action="reset">
                                    <i class="fas fa-bolt"></i>
                                    <span data-lang="hard_reset">{$wlsLang.hard_reset|default:'Hard Reset'|escape:'html'}</span>
                                </button>
                                <button class="vps-power-btn btn-primary" onclick="openConsole()" data-action="console" style="background: linear-gradient(135deg, #6366f1, #4f46e5); border-color: #4f46e5;">
                                    <i class="fas fa-terminal"></i>
                                    <span data-lang="console">{$wlsLang.console|default:'Console'|escape:'html'}</span>
                                </button>
                            {else}
                                <button class="vps-power-btn btn-success" onclick="vmAction('start')" data-action="start">
                                    <i class="fas fa-play"></i>
                                    <span data-lang="power_on">{$wlsLang.power_on|default:'Power On'|escape:'html'}</span>
                                </button>
                            {/if}
                        </div>
                    {else}
                        <div class="vps-power-controls" style="opacity: 0.5; pointer-events: none;">
                            <div style="display: flex; align-items: center; gap: 10px; padding: 10px 15px; background: linear-gradient(135deg, #1e293b, #0f172a); border-radius: 8px; color: #94a3b8;">
                                <i class="fas fa-spinner fa-spin"></i>
                                <span data-lang="vm_op_in_progress">{$wlsLang.vm_op_in_progress|default:'VM operation in progress...'|escape:'html'}</span>
                            </div>
                        </div>
                    {/if}
                        <div class="vps-right-actions">
                            <div class="vps-cancel-request-wrap">
                                {if $hasCancelRequest}
                                <span class="vps-cancel-request-btn vps-cancel-request-received">
                                    <i class="fas fa-check-circle"></i> <span data-lang="cancel_request_received">{$wlsLang.cancel_request_received|default:'Cancellation request received'|escape:'html'}</span>
                                </span>
                                {else}
                                <a href="{$WEB_ROOT}/clientarea.php?action=cancel&amp;id={$serviceid|escape:'url'}" class="vps-cancel-request-btn">
                                    <i class="fas fa-times-circle"></i> <span data-lang="cancel_request">{$wlsLang.cancel_request|default:'Cancellation Request'|escape:'html'}</span>
                                </a>
                                {/if}
                            </div>
                            {if !empty($configoptionsupgrade) || !empty($packagesupgrade)}
                            <div class="vps-upgrade-controls">
                            {if !empty($configoptionsupgrade)}
                            <a href="{$WEB_ROOT}/upgrade.php?type=configoptions&amp;id={$serviceid|escape:'url'}" class="vps-upgrade-btn">
                                <i class="fas fa-sliders-h"></i>
                                <span data-lang="upgrade_features">{$wlsLang.upgrade_features|default:'Upgrade Resources'|escape:'html'}</span>
                            </a>
                            {/if}
                            {if !empty($packagesupgrade)}
                            <a href="{$WEB_ROOT}/upgrade.php?type=package&amp;id={$serviceid|escape:'url'}" class="vps-upgrade-btn">
                                <i class="fas fa-box-open"></i>
                                <span data-lang="upgrade_package">{$wlsLang.upgrade_package|default:'Upgrade Package'|escape:'html'}</span>
                            </a>
                            {/if}
                            </div>
                            {/if}
                        </div>
                    </div>
                </div>
            </div>

            <div class="vps-op-banner" id="vmOperationBanner" role="status" aria-live="polite">
                <div class="vps-op-banner-left">
                    <div class="vps-op-banner-spinner" aria-hidden="true"></div>
                    <div style="min-width: 0;">
                        <div class="vps-op-banner-title-row">
                            <span class="vps-op-banner-title" id="opBannerTitle">{$wlsLang.op_processing|default:'Server Operation in Progress'|escape:'html'}</span>
                            <span class="vps-op-banner-pill">
                                <span class="status-dot"></span>
                                <span id="opBannerStatusText">{$wlsLang.op_status_prefix|default:'Status'|escape:'html'}</span>
                            </span>
                            <span class="vps-op-banner-elapsed" id="opBannerElapsed">00:00</span>
                        </div>
                        <p class="vps-op-banner-desc" id="opBannerDesc">{$wlsLang.op_bg_desc|default:'This operation is running in the background and may take a few minutes. You can freely browse tabs and WHMCS pages in the meantime.'|escape:'html'}</p>
                        <div class="vps-op-banner-warning" id="opBannerWarning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span id="opBannerWarningText">{$wlsLang.op_poll_error|default:'Temporary connection issue while checking status. You can retry or refresh the page.'|escape:'html'}</span>
                        </div>
                    </div>
                </div>
                <div class="vps-op-banner-actions">
                    <button type="button" class="vps-op-banner-btn" id="opBannerCheckBtn" onclick="checkVMStatusFromAPI(true)">
                        <i class="fas fa-sync-alt"></i>
                        <span id="opBannerCheckLabel">{$wlsLang.op_check_now|default:'Check Status'|escape:'html'}</span>
                    </button>
                    <button type="button" class="vps-op-banner-btn vps-op-banner-btn-primary" id="opBannerRefreshBtn" onclick="location.reload()" style="display: none;">
                        <i class="fas fa-redo"></i>
                        <span>{$wlsLang.op_refresh_page|default:'Refresh Page'|escape:'html'}</span>
                    </button>
                </div>
                <div class="vps-op-banner-progress" aria-hidden="true">
                    <div class="vps-op-banner-progress-bar"></div>
                </div>
            </div>
            
             
            <div class="vps-tabs">
                <div class="vps-tabs-left">
                    <button class="vps-tab active" data-tab="overview">
                        <i class="fas fa-th-large"></i>
                        <span data-lang="tab_overview">{$wlsLang.tab_overview|default:'Overview'|escape:'html'}</span>
                    </button>
                    {if !isset($wlsCaps.can_metrics) || !empty($wlsCaps.can_metrics)}
                    <button class="vps-tab" data-tab="performance">
                        <i class="fas fa-chart-area"></i>
                        <span data-lang="tab_performance">{$wlsLang.tab_performance|default:'Performance'|escape:'html'}</span>
                    </button>
                    {/if}
                    {if !isset($wlsCaps.can_snapshots) || !empty($wlsCaps.can_snapshots)}
                    <button class="vps-tab" data-tab="snapshots">
                        <i class="fas fa-camera"></i>
                        <span data-lang="tab_snapshots">{$wlsLang.tab_snapshots|default:'Snapshots'|escape:'html'}</span>
                    </button>
                    {/if}
                    <button class="vps-tab" data-tab="network">
                        <i class="fas fa-network-wired"></i>
                        <span data-lang="tab_network">{$wlsLang.tab_network|default:'Network'|escape:'html'}</span>
                    </button>
                    <button class="vps-tab" data-tab="storage">
                        <i class="fas fa-hdd"></i>
                        <span data-lang="tab_storage">{$wlsLang.tab_storage|default:'Storage'|escape:'html'}</span>
                    </button>
                    <button class="vps-tab" data-tab="rebuild">
                        <i class="fas fa-sync-alt"></i>
                        <span data-lang="tab_rebuild">{$wlsLang.tab_rebuild|default:'Rebuild'|escape:'html'}</span>
                    </button>
                    <button class="vps-tab" data-tab="settings">
                        <i class="fas fa-cog"></i>
                        <span data-lang="tab_settings">{$wlsLang.tab_settings|default:'Settings'|escape:'html'}</span>
                    </button>
                </div>
                <div class="vps-tabs-right">
                    <button class="vps-sync-btn" onclick="syncVMData()" id="sync-vm-btn">
                        <i class="fas fa-sync"></i>
                        <span data-lang="sync_data">{$wlsLang.sync_data|default:'Sync Data'|escape:'html'}</span>
                    </button>
                </div>
            </div>
            
             
            <div class="vps-tab-content active" id="tab-overview">
                 
                <svg width="0" height="0">
                    <defs>
                        <linearGradient id="gradient-cpu" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#6366f1" />
                            <stop offset="100%" stop-color="#8b5cf6" />
                        </linearGradient>
                        <linearGradient id="gradient-ram" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#10b981" />
                            <stop offset="100%" stop-color="#34d399" />
                        </linearGradient>
                        <linearGradient id="gradient-disk" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#f59e0b" />
                            <stop offset="100%" stop-color="#fbbf24" />
                        </linearGradient>
                    </defs>
                </svg>
                
                 
                <div class="vps-resource-grid">
                     
                    <div class="vps-resource-card card-cpu">
                        <div class="vps-resource-card-content">
                            <div class="vps-resource-ring">
                                <svg viewBox="0 0 36 36">
                                    <circle class="ring-bg" cx="18" cy="18" r="15.915"/>
                                    <circle class="ring-fill cpu" cx="18" cy="18" r="15.915" 
                                        stroke-dasharray="100, 100" 
                                        stroke-dashoffset="0"/>
                                </svg>
                                <div class="vps-resource-ring-icon cpu">
                                    <i class="fas fa-microchip"></i>
                                </div>
                            </div>
                            <div class="vps-resource-info">
                                <div class="vps-resource-label" data-lang="cpu_cores">{$wlsLang.cpu_cores|default:'CPU Cores'|escape:'html'}</div>
                                <div class="vps-resource-value">{$vmInfo.cores|default:'N/A'}<span>vCPU</span></div>
                                <div class="vps-resource-subtitle" data-lang="processor">{$wlsLang.processor|default:'Processor'|escape:'html'}</div>
                            </div>
                        </div>
                    </div>
                    
                     
                    <div class="vps-resource-card card-ram">
                        <div class="vps-resource-card-content">
                            <div class="vps-resource-ring">
                                <svg viewBox="0 0 36 36">
                                    <circle class="ring-bg" cx="18" cy="18" r="15.915"/>
                                    <circle class="ring-fill ram" cx="18" cy="18" r="15.915" 
                                        stroke-dasharray="100, 100" 
                                        stroke-dashoffset="0"/>
                                </svg>
                                <div class="vps-resource-ring-icon ram">
                                    <i class="fas fa-memory"></i>
                                </div>
                            </div>
                            <div class="vps-resource-info">
                                <div class="vps-resource-label" data-lang="memory">{$wlsLang.memory|default:'Memory'|escape:'html'}</div>
                                <div class="vps-resource-value">{$vmInfo.memory_gb|default:'0.0'|escape:'html'}<span>GB</span></div>
                                <div class="vps-resource-subtitle">{$vmInfo.memory|default:'N/A'|escape:'html'} MB RAM</div>
                            </div>
                        </div>
                    </div>
                    
                     
                    <div class="vps-resource-card card-disk">
                        <div class="vps-resource-card-content">
                            <div class="vps-resource-ring">
                                <svg viewBox="0 0 36 36">
                                    <circle class="ring-bg" cx="18" cy="18" r="15.915"/>
                                    <circle class="ring-fill disk" cx="18" cy="18" r="15.915" 
                                        stroke-dasharray="100, 100" 
                                        stroke-dashoffset="0"/>
                                </svg>
                                <div class="vps-resource-ring-icon disk">
                                    <i class="fas fa-hdd"></i>
                                </div>
                            </div>
                            <div class="vps-resource-info">
                                <div class="vps-resource-label" data-lang="storage">{$wlsLang.storage|default:'Storage'|escape:'html'}</div>
                                <div class="vps-resource-value">{$vmInfo.disk|default:'N/A'}<span>GB</span></div>
                                <div class="vps-resource-subtitle" data-lang="nvme_ssd">{$wlsLang.nvme_ssd|default:'NVMe SSD'|escape:'html'}</div>
                            </div>
                        </div>
                    </div>
                    
                </div>
                
                 
                <div class="vps-quick-stats vps-quick-stats-3">
                    <div class="vps-stat-item">
                        <div class="vps-stat-icon ip">
                            <i class="fas fa-globe"></i>
                        </div>
                        <div class="vps-stat-content">
                            <div class="vps-stat-label">IPv4</div>
                            <div class="vps-stat-value">{$vmInfo.ip_address|default:$dedicatedip|default:'N/A'|escape:'html'}</div>
                        </div>
                        <button class="vps-stat-copy" onclick="copyToClipboard('{$vmInfo.ip_address|default:$dedicatedip|escape:'javascript'|escape:'html'}', this)" title="Copy">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    
                    <div class="vps-stat-item">
                        <div class="vps-stat-icon" style="background: linear-gradient(135deg, #e0e7ff, #c7d2fe); color: #4f46e5;">
                            <i class="fas fa-network-wired"></i>
                        </div>
                        <div class="vps-stat-content">
                            <div class="vps-stat-label">IPv6</div>
                            <div class="vps-stat-value">{$vmInfo.ipv6|default:'N/A'|escape:'html'}</div>
                        </div>
                        {if $vmInfo.ipv6}
                        <button class="vps-stat-copy" onclick="copyToClipboard('{$vmInfo.ipv6|escape:'javascript'|escape:'html'}', this)" title="Copy">
                            <i class="fas fa-copy"></i>
                        </button>
                        {/if}
                    </div>
                    
                    <div class="vps-stat-item">
                        <div class="vps-stat-icon uptime">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="vps-stat-content">
                            <div class="vps-stat-label" data-lang="status">{$wlsLang.status|default:'Status'|escape:'html'}</div>
                            <div class="vps-stat-value" style="color:{if $vmInfo.vm_status == 'running'}#10b981{else}#ef4444{/if};">
                                {if $vmInfo.vm_status == 'running'}● <span data-lang="online_label">{$wlsLang.online_label|default:'Online'|escape:'html'}</span>{else}○ <span data-lang="offline_label">{$wlsLang.offline_label|default:'Offline'|escape:'html'}</span>{/if}
                            </div>
                        </div>
                    </div>
                </div>
                
                {if $vmInfo.has_bandwidth}
                <div class="vps-quick-stats vps-quick-stats-3" style="margin-top: 14px;">
                    <div class="vps-stat-item">
                        <div class="vps-stat-icon" style="background: linear-gradient(135deg, #dcfce7, #bbf7d0); color: #15803d;">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                        <div class="vps-stat-content">
                            <div class="vps-stat-label" data-lang="bandwidth_in">{$wlsLang.bandwidth_in|default:'Inbound Traffic'|escape:'html'}</div>
                            <div class="vps-stat-value">{$vmInfo.bandwidth_in|default:'0 B'|escape:'html'}</div>
                        </div>
                    </div>
                    <div class="vps-stat-item">
                        <div class="vps-stat-icon" style="background: linear-gradient(135deg, #dbeafe, #bfdbfe); color: #1d4ed8;">
                            <i class="fas fa-arrow-up"></i>
                        </div>
                        <div class="vps-stat-content">
                            <div class="vps-stat-label" data-lang="bandwidth_out">{$wlsLang.bandwidth_out|default:'Outbound Traffic'|escape:'html'}</div>
                            <div class="vps-stat-value">{$vmInfo.bandwidth_out|default:'0 B'|escape:'html'}</div>
                        </div>
                    </div>
                    <div class="vps-stat-item">
                        <div class="vps-stat-icon" style="background: linear-gradient(135deg, #ede9fe, #ddd6fe); color: #6d28d9;">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <div class="vps-stat-content">
                            <div class="vps-stat-label" data-lang="bandwidth_total">{$wlsLang.bandwidth_total|default:'Total Bandwidth'|escape:'html'}</div>
                            <div class="vps-stat-value">{$vmInfo.bandwidth_total|default:'0 B'|escape:'html'}</div>
                        </div>
                    </div>
                </div>
                {/if}
                
                 
                <div class="vps-os-banner">
                    <div class="vps-os-banner-content">
                        <div class="vps-os-banner-icon {if $vmInfo.is_windows}windows{else}linux{/if}">
                            <i class="{$vmInfo.os_icon|default:'fab fa-linux'|escape:'html'}"></i>
                        </div>
                        <div class="vps-os-banner-info">
                            <h4>{$vmInfo.template|default:'Operating System'|escape:'html'}</h4>
                            <div class="os-type">
                                <span class="os-badge {if $vmInfo.is_windows}windows{else}linux{/if}">
                                    {if $vmInfo.is_windows}
                                        <i class="fab fa-windows"></i> Windows
                                    {else}
                                        <i class="fab fa-linux"></i> Linux
                                    {/if}
                                </span>
                                <span data-lang="os_template">{$wlsLang.os_template|default:'Operating System'|escape:'html'}</span>
                            </div>
                        </div>
                    </div>
                    <a href="javascript:void(0)" class="vps-os-banner-rebuild" onclick="document.querySelector('[data-tab=rebuild]').click()">
                        <i class="fas fa-sync-alt"></i>
                        <span data-lang="rebuild">{$wlsLang.rebuild|default:'Rebuild'|escape:'html'}</span>
                    </a>
                </div>
                
                 
                <div class="vps-access-card">
                    <div class="vps-access-header">
                        {if $vmInfo.is_windows}
                            <i class="fas fa-desktop"></i>
                            <h3 data-lang="rdp_title">{$wlsLang.rdp_title|default:'Remote Desktop (RDP)'|escape:'html'}</h3>
                        {else}
                            <i class="fas fa-terminal"></i>
                            <h3 data-lang="access_credentials">{$wlsLang.access_credentials|default:'Access Credentials'|escape:'html'}</h3>
                        {/if}
                    </div>
                    
                    <div class="vps-access-grid">
                        <div class="vps-access-item">
                            <div class="vps-access-item-label" data-lang="username">{$wlsLang.username|default:'Username'|escape:'html'}</div>
                            <div class="vps-access-item-value">
                                {if $vmInfo.is_windows}
                                    <code>Administrator</code>
                                    <button class="vps-access-btn" onclick="copyToClipboard('Administrator', this)">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                {else}
                                    <code>{$vmInfo.username|default:'root'|escape:'html'}</code>
                                    <button class="vps-access-btn" onclick="copyToClipboard('{$vmInfo.username|default:'root'|escape:'javascript'|escape:'html'}', this)">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                {/if}
                            </div>
                        </div>
                        
                        <div class="vps-access-item">
                            <div class="vps-access-item-label" data-lang="password">{$wlsLang.password|default:'Password'|escape:'html'}</div>
                            <div class="vps-access-item-value">
                                <code class="password-mask">
                                    <span id="password-hidden-new">••••••••</span>
                                    <span id="password-visible-new" style="display:none;">{$vmInfo.password|default:''|escape:'html'}</span>
                                </code>
                                <button class="vps-access-btn" onclick="togglePasswordNew()">
                                    <i class="fas fa-eye" id="password-icon-new"></i>
                                </button>
                                <button class="vps-access-btn" onclick="copyPasswordNew(this)">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="vps-ssh-command">
                            {if $vmInfo.is_windows}
                            <i class="fas fa-desktop" style="color:#60a5fa;"></i>
                            <code>mstsc /v:{$vmInfo.ip_address|default:$dedicatedip|escape:'html'}</code>
                            <span style="color:#94a3b8;font-size:0.8rem;margin-left:8px;">(User: Administrator)</span>
                            <button class="vps-access-btn" onclick="copyToClipboard('mstsc /v:{$vmInfo.ip_address|default:$dedicatedip|escape:'javascript'|escape:'html'}', this)" title="Copy RDP Command">
                                <i class="fas fa-copy"></i>
                            </button>
                        {else}
                            <i class="fas fa-terminal"></i>
                            <code>ssh {$vmInfo.username|default:'root'|escape:'html'}@{$vmInfo.ip_address|default:$dedicatedip|escape:'html'}</code>
                            <button class="vps-access-btn" onclick="copyToClipboard('ssh {$vmInfo.username|default:'root'|escape:'javascript'|escape:'html'}@{$vmInfo.ip_address|default:$dedicatedip|escape:'javascript'|escape:'html'}', this)" title="Copy SSH Command">
                                <i class="fas fa-copy"></i>
                            </button>
                        {/if}
                    </div>
                </div>
            </div>
            
             
            <div class="vps-tab-content" id="tab-network">
                <div class="vps-card">
                    <div class="vps-card-header" style="display:flex;justify-content:space-between;align-items:center;">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div class="vps-card-icon icon-network">
                                <i class="fas fa-network-wired"></i>
                            </div>
                            <h3 class="vps-card-title" data-lang="network_interfaces">{$wlsLang.network_interfaces|default:'Network Interfaces'|escape:'html'}</h3>
                        </div>
                        {if !isset($wlsCapabilities.can_interfaces) || $wlsCapabilities.can_interfaces}
                        <button class="vps-btn vps-btn-primary" onclick="openAddNetworkModal()" style="padding:8px 16px;font-size:0.85rem;">
                            <i class="fas fa-plus"></i>
                            <span data-lang="add_interface">{$wlsLang.add_interface|default:'Add Interface'|escape:'html'}</span>
                        </button>
                        {/if}
                    </div>
                    
                    <div id="network-interfaces-list">
                        {if $vmInfo.interfaces_count > 0}
                            {foreach from=$vmInfo.interfaces key=ifaceName item=iface}
                            <div class="vps-interface" style="background:#f8fafc;border-radius:12px;padding:20px;margin-bottom:15px;border-left:4px solid {if $ifaceName == 'net0'}#6366f1{else}#10b981{/if};">
                                <div class="vps-interface-header" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
                                    <span class="vps-interface-name" style="font-weight:600;font-size:1.1rem;color:#1e293b;">
                                        <i class="fas fa-ethernet" style="margin-right:8px;color:{if $ifaceName == 'net0'}#6366f1{else}#10b981{/if};"></i>
                                        {$ifaceName|escape:'html'}
                                        {if $ifaceName == 'net0'}
                                        <span class="vps-interface-badge" data-lang="primary_badge" style="margin-left:10px;padding:4px 12px;background:#6366f1;color:white;border-radius:20px;font-size:0.75rem;font-weight:600;">{$wlsLang.primary_badge|default:'Primary'|escape:'html'}</span>
                                        {/if}
                                    </span>
                                    <span style="font-size:0.8rem;color:#64748b;">
                                        <i class="fas fa-microchip"></i> {$iface.model|default:'virtio'|escape:'html'}
                                    </span>
                                </div>
                                
                                <div class="vps-ip-list">
                                    {if isset($iface.ip) && $iface.ip}
                                        {foreach from=$iface.ip item=ipData}
                                        {assign var="wlsIpType" value=$ipData.type|default:'ipv4'}
                                        {assign var="wlsIpAddr" value=$ipData.ipaddress|default:($ipData.ip|default:'')}
                                        <div class="vps-ip-card" style="background:white;border-radius:10px;margin-bottom:10px;border:1px solid #e5e7eb;overflow:hidden;">
                                            <div style="display:flex;align-items:center;gap:12px;padding:10px 14px;background:linear-gradient(135deg, {if $wlsIpType == 'ipv6'}#8b5cf6, #7c3aed{else}#3b82f6, #1d4ed8{/if});color:white;">
                                                <span style="font-family:monospace;font-size:0.95rem;font-weight:600;flex:1;word-break:break-all;">{$wlsIpAddr|escape:'html'}</span>
                                                <span style="background:rgba(255,255,255,0.2);padding:3px 8px;border-radius:4px;font-size:0.7rem;font-weight:600;text-transform:uppercase;">{$wlsIpType|escape:'html'}</span>
                                                <button class="vps-access-btn" onclick="copyToClipboard('{$wlsIpAddr|escape:'javascript'|escape:'html'}', this)" title="Copy IP" style="background:rgba(255,255,255,0.2);border:none;color:white;padding:5px 8px;border-radius:5px;cursor:pointer;">
                                                    <i class="fas fa-copy"></i>
                                                </button>
                                            </div>
                                            <div class="vps-ip-meta-grid" style="padding:10px 14px;display:grid;grid-template-columns:repeat(3, 1fr);gap:8px;font-size:0.85rem;">
                                                <div>
                                                    <div style="font-size:0.7rem;color:#64748b;text-transform:uppercase;">Gateway</div>
                                                    <div style="font-family:monospace;color:#1e293b;">{$ipData.gateway|default:'-'|escape:'html'}</div>
                                                </div>
                                                <div>
                                                    <div style="font-size:0.7rem;color:#64748b;text-transform:uppercase;">Mask</div>
                                                    <div style="font-family:monospace;color:#1e293b;">{$ipData.mask|default:'-'|escape:'html'}</div>
                                                </div>
                                                <div>
                                                    <div style="font-size:0.7rem;color:#64748b;text-transform:uppercase;">Network</div>
                                                    <div style="font-family:monospace;color:#1e293b;">{$ipData.network|default:'-'|escape:'html'}</div>
                                                </div>
                                            </div>
                                        </div>
                                        {/foreach}
                                    {else}
                                        <div style="padding:15px;background:white;border-radius:8px;color:#64748b;text-align:center;border:1px dashed #d1d5db;">
                                            <i class="fas fa-info-circle"></i> <span data-lang="no_ip_assigned">{$wlsLang.no_ip_assigned|default:'No IP addresses assigned to this interface'|escape:'html'}</span>
                                        </div>
                                    {/if}
                                </div>
                                
                                <div style="margin-top:12px;padding-top:12px;border-top:1px solid #e5e7eb;font-size:0.8rem;color:#64748b;display:flex;justify-content:space-between;align-items:center;">
                                    <span>
                                        <i class="fas fa-barcode"></i> MAC: <span style="font-family:monospace;">{$iface.mac|default:'-'|escape:'html'}</span>
                                    </span>
                                    {if $ifaceName != 'net0'}
                                    <button class="vps-btn vps-btn-danger" onclick="deleteNetworkInterface('{$ifaceName|escape:'javascript'|escape:'html'}')" style="padding:6px 12px;font-size:0.8rem;background:#ef4444;color:white;border:none;border-radius:6px;cursor:pointer;">
                                        <i class="fas fa-trash"></i> <span data-lang="delete">{$wlsLang.delete|default:'Delete'|escape:'html'}</span>
                                    </button>
                                    {/if}
                                </div>
                            </div>
                            {/foreach}
                        {else}
                             
                            <div class="vps-interface" style="background:#f8fafc;border-radius:12px;padding:20px;border-left:4px solid #6366f1;">
                                <div class="vps-interface-header" style="margin-bottom:15px;">
                                    <span style="font-weight:600;font-size:1.1rem;color:#1e293b;">
                                        <i class="fas fa-ethernet" style="margin-right:8px;color:#6366f1;"></i>
                                        net0
                                        <span style="margin-left:10px;padding:4px 12px;background:#6366f1;color:white;border-radius:20px;font-size:0.75rem;">Primary</span>
                                    </span>
                                </div>
                                <div class="vps-ip-list">
                                    {if $vmInfo.ip_address}
                                    <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;background:white;border-radius:8px;margin-bottom:8px;border:1px solid #e5e7eb;">
                                        <span style="font-family:monospace;font-size:0.95rem;color:#1e293b;flex:1;">{$vmInfo.ip_address|escape:'html'}</span>
                                        <span style="background:linear-gradient(135deg, #3b82f6, #1d4ed8);color:white;padding:4px 10px;border-radius:5px;font-size:0.75rem;font-weight:600;">IPv4</span>
                                        <button onclick="copyToClipboard('{$vmInfo.ip_address|escape:'javascript'|escape:'html'}', this)" style="background:transparent;border:1px solid #d1d5db;color:#64748b;padding:6px 10px;border-radius:6px;cursor:pointer;">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                    {/if}
                                    {if $vmInfo.ipv6}
                                    <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;background:white;border-radius:8px;border:1px solid #e5e7eb;">
                                        <span style="font-family:monospace;font-size:0.95rem;color:#1e293b;flex:1;">{$vmInfo.ipv6|escape:'html'}</span>
                                        <span style="background:linear-gradient(135deg, #8b5cf6, #7c3aed);color:white;padding:4px 10px;border-radius:5px;font-size:0.75rem;font-weight:600;">IPv6</span>
                                        <button onclick="copyToClipboard('{$vmInfo.ipv6|escape:'javascript'|escape:'html'}', this)" style="background:transparent;border:1px solid #d1d5db;color:#64748b;padding:6px 10px;border-radius:6px;cursor:pointer;">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                    {/if}
                                </div>
                            </div>
                        {/if}
                    </div>
                    
                    {if !isset($wlsCapabilities.can_rdns) || $wlsCapabilities.can_rdns}
                    <div style="margin-top:20px;">
                        <h4 data-lang="reverse_dns" style="margin-bottom:15px;">{$wlsLang.reverse_dns|default:'Reverse DNS (rDNS)'|escape:'html'}</h4>
                        
                        {if $vmInfo.all_rdns_count > 0}
                            {foreach from=$vmInfo.all_rdns key=ip item=rdnsData}
                            <div class="vps-rdns-item" style="display:flex;gap:10px;align-items:center;margin-bottom:12px;padding:12px;background:#f8fafc;border-radius:10px;border:1px solid #e5e7eb;">
                                <div style="min-width:140px;">
                                    <span class="vps-ip-badge" style="background:linear-gradient(135deg, #3b82f6, #1d4ed8);color:white;padding:6px 12px;border-radius:6px;font-family:monospace;font-size:0.85rem;">{$ip|escape:'html'}</span>
                                </div>
                                <input type="text" class="rdns-input form-control" data-ip="{$ip|escape:'html'}" placeholder="hostname.example.com" value="{$rdnsData.rdns|default:''|escape:'html'}" style="flex:1;padding:10px 12px;border-radius:8px;border:1px solid #d1d5db;font-size:0.9rem;">
                                <button class="vps-btn vps-btn-primary" onclick="updateRDNS('{$ip|escape:'javascript'|escape:'html'}')" style="padding:10px 16px;">
                                    <i class="fas fa-save"></i>
                                </button>
                            </div>
                            {/foreach}
                        {else}
                             
                            <div class="vps-rdns-item" style="display:flex;gap:10px;align-items:center;margin-bottom:12px;padding:12px;background:#f8fafc;border-radius:10px;border:1px solid #e5e7eb;">
                                <div style="min-width:140px;">
                                    <span class="vps-ip-badge" style="background:linear-gradient(135deg, #3b82f6, #1d4ed8);color:white;padding:6px 12px;border-radius:6px;font-family:monospace;font-size:0.85rem;">{$vmInfo.ip_address|escape:'html'}</span>
                                </div>
                                <input type="text" id="rdns-input" class="rdns-input form-control" data-ip="{$vmInfo.ip_address|escape:'html'}" placeholder="hostname.example.com" value="{$vmInfo.rdns|default:''|escape:'html'}" style="flex:1;padding:10px 12px;border-radius:8px;border:1px solid #d1d5db;font-size:0.9rem;">
                                <button class="vps-btn vps-btn-primary" onclick="updateRDNS('{$vmInfo.ip_address|escape:'javascript'|escape:'html'}')" style="padding:10px 16px;">
                                    <i class="fas fa-save"></i>
                                </button>
                            </div>
                        {/if}
                        
                        <p style="margin-top:10px;font-size:0.85rem;color:#64748b;">
                            <i class="fas fa-info-circle"></i> 
                            <span data-lang="rdns_help">{$wlsLang.rdns_help|default:'rDNS records may take up to 24 hours to propagate globally.'|escape:'html'}</span>
                        </p>
                    </div>
                    {/if}
                </div>
            </div>
            
             
            <div class="vps-tab-content" id="tab-storage">
                <div class="vps-card">
                    <div class="vps-card-header">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div class="vps-card-icon" style="background:linear-gradient(135deg, #f59e0b, #d97706);">
                                <i class="fas fa-hdd"></i>
                            </div>
                            <h3 class="vps-card-title" data-lang="storage_disks">{$wlsLang.storage_disks|default:'Storage Disks'|escape:'html'}</h3>
                        </div>
                    </div>
                    
                    <div id="storage-disks-list">
                        {if $vmInfo.storage_count > 0}
                            {foreach from=$vmInfo.storage key=diskKey item=disk}
                            <div class="vps-disk-item" style="background:#f8fafc;border-radius:12px;padding:20px;margin-bottom:15px;border-left:4px solid {if !empty($disk.bootable)}#6366f1{else}#10b981{/if};">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <div style="width:48px;height:48px;background:linear-gradient(135deg, {if !empty($disk.bootable)}#6366f1, #4f46e5{else}#10b981, #059669{/if});border-radius:12px;display:flex;align-items:center;justify-content:center;">
                                            <i class="fas fa-{if !empty($disk.cdrom)}compact-disc{else}hdd{/if}" style="color:white;font-size:1.3rem;"></i>
                                        </div>
                                        <div>
                                            <div style="font-weight:600;font-size:1.1rem;color:#1e293b;">
                                                {$disk.name|default:$diskKey|escape:'html'}
                                                {if !empty($disk.bootable)}
                                                <span data-lang="boot_disk" style="margin-left:8px;padding:3px 10px;background:#6366f1;color:white;border-radius:15px;font-size:0.7rem;font-weight:600;">{$wlsLang.boot_disk|default:'Boot Disk'|escape:'html'}</span>
                                                {/if}
                                                {if !empty($disk.cdrom)}
                                                <span style="margin-left:8px;padding:3px 10px;background:#f59e0b;color:white;border-radius:15px;font-size:0.7rem;font-weight:600;">CD-ROM</span>
                                                {/if}
                                                {if !empty($disk.cloudinit)}
                                                <span style="margin-left:8px;padding:3px 10px;background:#06b6d4;color:white;border-radius:15px;font-size:0.7rem;font-weight:600;">CloudInit</span>
                                                {/if}
                                            </div>
                                            <div style="font-size:0.85rem;color:#64748b;">{$disk.type|default:'disk'|escape:'html'} | {$disk.format|default:'raw'|escape:'html'}</div>
                                        </div>
                                    </div>
                                    <div style="text-align:right;">
                                        <div style="font-size:1.8rem;font-weight:700;color:#1e293b;">
                                            {$disk.size_gb|default:0|escape:'html'}<span style="font-size:0.9rem;color:#64748b;font-weight:400;">GB</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="vps-disk-meta-grid">
                                    <div>
                                        <div style="font-size:0.7rem;color:#64748b;text-transform:uppercase;margin-bottom:4px;" data-lang="disk_zone">{$wlsLang.disk_zone|default:'Zone'|escape:'html'}</div>
                                        <div style="font-weight:600;color:#1e293b;">
                                            <i class="fas fa-server" style="color:#6366f1;margin-right:6px;"></i>{$disk.zone|default:'NVMe'|escape:'html'}
                                        </div>
                                    </div>
                                    <div>
                                        <div style="font-size:0.7rem;color:#64748b;text-transform:uppercase;margin-bottom:4px;" data-lang="storage">{$wlsLang.storage|default:'Storage'|escape:'html'}</div>
                                        <div style="font-weight:600;color:#1e293b;">
                                            <i class="fas fa-database" style="color:#10b981;margin-right:6px;"></i>{$wlsLang.nvme_ssd|default:'NVMe SSD'|escape:'html'}
                                        </div>
                                    </div>
                                    <div>
                                        <div style="font-size:0.7rem;color:#64748b;text-transform:uppercase;margin-bottom:4px;" data-lang="mount_point">{$wlsLang.mount_point|default:'Mount Point'|escape:'html'}</div>
                                        <div style="font-family:monospace;color:#1e293b;">{$disk.mp|default:'/'|escape:'html'}</div>
                                    </div>
                                    <div>
                                        <div style="font-size:0.7rem;color:#64748b;text-transform:uppercase;margin-bottom:4px;" data-lang="status">{$wlsLang.status|default:'Status'|escape:'html'}</div>
                                        <div>
                                            {if !empty($disk.locked)}
                                            <span style="padding:4px 10px;background:#3b82f6;color:white;border-radius:15px;font-size:0.75rem;font-weight:600;">
                                                <i class="fas fa-shield-alt"></i> <span data-lang="protected_disk">{$wlsLang.protected_disk|default:'Protected'|escape:'html'}</span>
                                            </span>
                                            {else}
                                            <span style="padding:4px 10px;background:#10b981;color:white;border-radius:15px;font-size:0.75rem;font-weight:600;">
                                                <i class="fas fa-check"></i> <span data-lang="active_badge">{$wlsLang.active_badge|default:'Active'|escape:'html'}</span>
                                            </span>
                                            {/if}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            {/foreach}
                        {else}
                            <div style="padding:40px;text-align:center;color:#64748b;">
                                <i class="fas fa-hdd" style="font-size:3rem;color:#d1d5db;margin-bottom:15px;"></i>
                                <p data-lang="no_storage_info">{$wlsLang.no_storage_info|default:'No storage information available'|escape:'html'}</p>
                            </div>
                        {/if}
                    </div>
                    
                    <div style="margin-top:20px;padding:15px;background:linear-gradient(135deg, #f0f9ff, #e0f2fe);border-radius:10px;border:1px solid #bae6fd;">
                        <div style="display:flex;align-items:center;gap:10px;color:#0369a1;">
                            <i class="fas fa-info-circle"></i>
                            <span data-lang="storage_info">{$wlsLang.storage_info|default:'Storage information is synchronized from your VPS. Use "Sync Data" to refresh.'|escape:'html'}</span>
                        </div>
                    </div>
                </div>
            </div>
            
             
            <div class="vps-tab-content" id="tab-rebuild">
                <div class="vps-alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="vps-alert-content">
                        <h4 data-lang="rebuild_warning">{$wlsLang.rebuild_warning|default:'Warning'|escape:'html'}</h4>
                        <p data-lang="rebuild_warning_desc">{$wlsLang.rebuild_warning_desc|default:'Rebuilding will erase all data on your VPS. This action cannot be undone. Please backup your data before proceeding.'|escape:'html'}</p>
                    </div>
                </div>
                
                <div class="vps-card">
                    <div class="vps-card-header">
                        <div class="vps-card-icon icon-rebuild">
                            <i class="fas fa-sync-alt"></i>
                        </div>
                        <h3 class="vps-card-title" data-lang="select_os">{$wlsLang.select_os|default:'Select Operating System'|escape:'html'}</h3>
                    </div>
                    
                    <div class="vps-template-grid" id="os-templates" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px;">
                        <div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--vps-gray);">
                            <i class="fas fa-spinner fa-spin" style="font-size:2rem;margin-bottom:12px;color:var(--vps-primary);"></i>
                            <p data-lang="loading_templates">{$wlsLang.loading_templates|default:'Loading operating systems...'|escape:'html'}</p>
                        </div>
                    </div>
                    
                    <input type="hidden" id="selected-template-id" value="">
                    
                    <div style="margin-top:25px;padding-top:20px;border-top:1px solid var(--vps-border);">
                        <label style="display:flex;align-items:center;gap:10px;margin-bottom:20px;cursor:pointer;">
                            <input type="checkbox" id="rebuild-confirm" style="width:20px;height:20px;">
                            <span data-lang="rebuild_confirm">{$wlsLang.rebuild_confirm|default:'I understand that all data will be permanently deleted'|escape:'html'}</span>
                        </label>
                        <button class="vps-btn vps-btn-danger" onclick="rebuildVM()" id="rebuild-btn" disabled>
                            <i class="fas fa-sync-alt"></i>
                            <span data-lang="rebuild_now">{$wlsLang.rebuild_now|default:'Rebuild Now'|escape:'html'}</span>
                        </button>
                    </div>
                </div>
            </div>
            
             
            <div class="vps-tab-content" id="tab-settings">
                <div class="vps-card">
                    <div class="vps-card-header">
                        <div class="vps-card-icon icon-server">
                            <i class="fas fa-cog"></i>
                        </div>
                        <h3 class="vps-card-title" data-lang="server_settings">{$wlsLang.server_settings|default:'Server Settings'|escape:'html'}</h3>
                    </div>
                    
                    <div class="vps-info-list">
                        <div class="vps-info-item">
                            <span class="vps-info-label" data-lang="server_label">{$wlsLang.server_label|default:'Server Label'|escape:'html'}</span>
                            <span class="vps-info-value" style="flex:1;">
                                <input type="text" id="server-label" class="form-control" value="{$vmInfo.label|default:$domain|escape:'html'}" style="width:100%;max-width:300px;padding:10px;border-radius:8px;border:1px solid var(--vps-border);">
                            </span>
                            <button class="vps-btn vps-btn-outline" onclick="updateLabel()">
                                <i class="fas fa-save"></i>
                            </button>
                        </div>
                        <div class="vps-info-item">
                            <span class="vps-info-label" data-lang="service_id_label">{$wlsLang.service_id_label|default:'Service ID'|escape:'html'}</span>
                            <span class="vps-info-value">#{$serviceid|escape:'html'}</span>
                        </div>
                        {if $vmInfo.location_short}
                        <div class="vps-info-item">
                            <span class="vps-info-label" data-lang="location_label">{$wlsLang.location_label|default:'Location'|escape:'html'}</span>
                            <span class="vps-info-value" style="display:inline-flex;align-items:center;gap:6px;">{$vmInfo.location_flag_svg nofilter} {$vmInfo.location_short|escape:'html'}</span>
                        </div>
                        {/if}
                        {if $vmInfo.last_sync}
                        <div class="vps-info-item">
                            <span class="vps-info-label" data-lang="last_sync">{$wlsLang.last_sync|default:'Last Synchronized'|escape:'html'}</span>
                            <span class="vps-info-value">{$vmInfo.last_sync|escape:'html'}</span>
                        </div>
                        {/if}
                    </div>
                </div>
            </div>

            {if !isset($wlsCaps.can_metrics) || !empty($wlsCaps.can_metrics)}
            <div class="vps-tab-content" id="tab-performance">
                <div class="wls-metrics-shell">
                    <div class="wls-metrics-toolbar">
                        <div class="wls-metrics-heading">
                            <div class="wls-metrics-heading-icon"><i class="fas fa-chart-area"></i></div>
                            <div>
                                <h3 data-lang="metrics_title">{$wlsLang.metrics_title|default:'Live Server Performance'|escape:'html'}</h3>
                                <p data-lang="metrics_subtitle">{$wlsLang.metrics_subtitle|default:'Real-time CPU, memory, network throughput, and disk I/O telemetry'|escape:'html'}</p>
                            </div>
                        </div>
                        <div class="wls-metrics-controls">
                            <div class="wls-tf-pills" id="wlsClientTfPills">
                                <button type="button" class="wls-tf-pill active" data-tf="hour" onclick="setClientMetricsTf('hour')">{$wlsLang.metrics_tf_hour|default:'1 Hour'|escape:'html'}</button>
                                <button type="button" class="wls-tf-pill" data-tf="day" onclick="setClientMetricsTf('day')">{$wlsLang.metrics_tf_day|default:'24 Hours'|escape:'html'}</button>
                                <button type="button" class="wls-tf-pill" data-tf="week" onclick="setClientMetricsTf('week')">{$wlsLang.metrics_tf_week|default:'7 Days'|escape:'html'}</button>
                                <button type="button" class="wls-tf-pill" data-tf="month" onclick="setClientMetricsTf('month')">{$wlsLang.metrics_tf_month|default:'30 Days'|escape:'html'}</button>
                                <button type="button" class="wls-tf-pill" data-tf="year" onclick="setClientMetricsTf('year')">{$wlsLang.metrics_tf_year|default:'1 Year'|escape:'html'}</button>
                            </div>
                            <div class="wls-tf-pills" id="wlsClientCfPills">
                                <button type="button" class="wls-tf-pill active" data-cf="AVERAGE" onclick="setClientMetricsCf('AVERAGE')">{$wlsLang.metrics_cf_avg|default:'Average'|escape:'html'}</button>
                                <button type="button" class="wls-tf-pill" data-cf="MAX" onclick="setClientMetricsCf('MAX')">{$wlsLang.metrics_cf_max|default:'Peak (Max)'|escape:'html'}</button>
                            </div>
                            <label class="wls-metrics-auto-lbl">
                                <input type="checkbox" id="wlsMetricsAutoCb" onchange="toggleClientMetricsAuto(this.checked)">
                                <span>{$wlsLang.metrics_auto_refresh|default:'Auto 30s'|escape:'html'}</span>
                            </label>
                            <button type="button" class="wls-metrics-refresh-btn" id="wlsClientMetricsRefreshBtn" onclick="loadClientVMMetrics(true)">
                                <i class="fas fa-sync-alt"></i>
                                <span>{$wlsLang.metrics_refresh|default:'Refresh'|escape:'html'}</span>
                            </button>
                        </div>
                    </div>

                    <div id="wlsClientMetricsRoot">
                        <div style="text-align:center;padding:56px 20px;color:#64748b;background:#fff;border:1px solid var(--vps-border);border-radius:16px;">
                            <i class="fas fa-spinner fa-spin" style="font-size:1.8rem;color:#6366f1;"></i>
                        </div>
                    </div>
                </div>
            </div>
            {/if}

            {if !isset($wlsCaps.can_snapshots) || !empty($wlsCaps.can_snapshots)}
            <div class="vps-tab-content" id="tab-snapshots">
                <div class="wls-snap-shell">
                    <div class="wls-snap-header">
                        <div class="wls-snap-header-top">
                            <div class="wls-metrics-heading">
                                <div class="wls-metrics-heading-icon" style="background:linear-gradient(135deg,#0ea5e9,#6366f1);"><i class="fas fa-camera"></i></div>
                                <div>
                                    <h3 data-lang="snap_title">{$wlsLang.snap_title|default:'Server Snapshots'|escape:'html'}</h3>
                                    <p data-lang="snap_subtitle">{$wlsLang.snap_subtitle|default:'Create instant restore points before updates or configuration changes'|escape:'html'}</p>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <button type="button" class="wls-metrics-refresh-btn" id="wlsClientSnapRefreshBtn" onclick="loadClientSnapshots(true)">
                                    <i class="fas fa-sync-alt"></i>
                                    <span>{$wlsLang.snap_refresh|default:'Refresh'|escape:'html'}</span>
                                </button>
                                {if !empty($configoptionsupgrade)}
                                <a href="{$WEB_ROOT}/upgrade.php?type=configoptions&amp;id={$serviceid|escape:'url'}" class="wls-metrics-refresh-btn" id="wlsClientSnapUpgradeBtn" style="display:none;text-decoration:none;color:#4f46e5;border-color:#c7d2fe;">
                                    <i class="fas fa-arrow-circle-up"></i>
                                    <span>{$wlsLang.snap_upgrade_quota|default:'Upgrade Quota'|escape:'html'}</span>
                                </a>
                                {/if}
                                <button type="button" class="wls-snap-btn-primary" id="wlsClientSnapCreateBtn" onclick="openCreateSnapModal()" style="display:none;">
                                    <i class="fas fa-plus"></i>
                                    <span>{$wlsLang.snap_create_btn|default:'Create Snapshot'|escape:'html'}</span>
                                </button>
                            </div>
                        </div>

                        <div class="wls-snap-quota-row">
                            <div style="font-size:0.82rem;font-weight:700;color:#334155;">
                                <i class="fas fa-layer-group" style="color:#6366f1;margin-right:5px;"></i>
                                <span>{$wlsLang.snap_quota_label|default:'Snapshot Quota'|escape:'html'}:</span>
                                <span id="wlsSnapQuotaText" style="margin-left:4px;color:#0f172a;">—</span>
                            </div>
                            <div class="wls-snap-quota-track">
                                <div class="wls-snap-quota-fill" id="wlsSnapQuotaFill" style="width:0%;"></div>
                            </div>
                            <div id="wlsSnapRemainingText" style="font-size:0.78rem;font-weight:600;color:#64748b;">—</div>
                        </div>
                    </div>

                    <div id="wlsSnapTaskBanner" class="wls-snap-notice wls-snap-notice-info" style="display:none;">
                        <i class="fas fa-spinner fa-spin"></i>
                        <span id="wlsSnapTaskText">{$wlsLang.snap_task_running|default:'Snapshot operation is running in the background...'|escape:'html'}</span>
                    </div>

                    <div id="wlsSnapPermBanner" class="wls-snap-notice wls-snap-notice-warn" style="display:none;">
                        <i class="fas fa-shield-alt"></i>
                        <span>{$wlsLang.snap_perm_restricted|default:'Snapshot write operations are not enabled on this server yet.'|escape:'html'}</span>
                    </div>

                    <div id="wlsSnapQuotaBanner" class="wls-snap-notice wls-snap-notice-warn" style="display:none;">
                        <i class="fas fa-info-circle"></i>
                        <span>{$wlsLang.snap_quota_full|default:'Snapshot quota reached.'|escape:'html'}</span>
                    </div>

                    <div id="wlsClientSnapshotsRoot">
                        <div style="text-align:center;padding:50px 20px;color:#64748b;background:#fff;border:1px solid var(--vps-border);border-radius:16px;">
                            <i class="fas fa-spinner fa-spin" style="font-size:1.7rem;color:#6366f1;"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Create Snapshot Modal -->
            <div class="wls-snap-modal-backdrop" id="wlsCreateSnapModal" onclick="if(event.target===this) closeCreateSnapModal();">
                <div class="wls-snap-modal-box">
                    <div class="wls-snap-modal-head">
                        <h4><i class="fas fa-camera" style="color:#6366f1;"></i> <span>{$wlsLang.snap_modal_title|default:'Create New Snapshot'|escape:'html'}</span></h4>
                        <button type="button" onclick="closeCreateSnapModal()" style="border:0;background:transparent;color:#64748b;cursor:pointer;font-size:1rem;"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="wls-snap-modal-body">
                        <div>
                            <label for="wlsSnapNameInput">{$wlsLang.snap_name_label|default:'Snapshot Name'|escape:'html'}</label>
                            <input type="text" id="wlsSnapNameInput" maxlength="40" placeholder="snap-20261217-2200">
                            <div style="font-size:0.75rem;color:#64748b;margin-top:4px;">{$wlsLang.snap_name_hint|default:'Start with a letter (2-40 chars: letters, numbers, -, _).'|escape:'html'}</div>
                        </div>
                        <div>
                            <label for="wlsSnapDescInput">{$wlsLang.snap_desc_label|default:'Description (Optional)'|escape:'html'}</label>
                            <input type="text" id="wlsSnapDescInput" maxlength="200" placeholder="{$wlsLang.snap_desc_ph|default:'e.g. Before OS update'|escape:'html'}">
                        </div>
                        <div id="wlsSnapRamWrap" style="padding:10px 12px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;">
                            <label style="display:flex;align-items:flex-start;gap:9px;margin:0;cursor:pointer;">
                                <input type="checkbox" id="wlsSnapRamCb" style="margin-top:3px;">
                                <span>
                                    <strong style="display:block;font-size:0.82rem;color:#0f172a;">{$wlsLang.snap_ram_label|default:'Include RAM state (Live snapshot)'|escape:'html'}</strong>
                                    <span style="display:block;font-size:0.74rem;font-weight:400;color:#64748b;margin-top:2px;">{$wlsLang.snap_ram_hint|default:'Preserves running memory state.'|escape:'html'}</span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="wls-snap-modal-foot">
                        <button type="button" class="wls-metrics-refresh-btn" onclick="closeCreateSnapModal()">{$wlsLang.cancel|default:'Cancel'|escape:'html'}</button>
                        <button type="button" class="wls-snap-btn-primary" id="wlsConfirmCreateSnapBtn" onclick="submitCreateSnapshot()">
                            <i class="fas fa-camera"></i> <span>{$wlsLang.snap_create_btn|default:'Create Snapshot'|escape:'html'}</span>
                        </button>
                    </div>
                </div>
            </div>
            {/if}
            
             
            <button class="vps-refresh-btn" onclick="refreshData()" title="Refresh">
                <i class="fas fa-sync-alt"></i>
            </button>
        {/if}
    </div>

    <script src="{$WEB_ROOT|default:""|escape:"html"}/modules/servers/WhiteLabelServices/assets/wls-metrics-charts.js?v=1.0.0"></script>
    <script>
        var wlsClientAreaUrl = '{$WEB_ROOT|default:""|escape:"javascript"}/clientarea.php';

        function applyWlsFullWidthLayout() {
            var $jq = window.jQuery || window.$;
            if (!$jq) return;
            // WHMCS Twenty-One / Lagom / Bootstrap 4+
            $jq('.primary-content').removeClass('col-lg-8 col-lg-9 col-xl-9').addClass('col-lg-12 col-xl-12');
            // WHMCS Six / Bootstrap 3
            $jq('.main-content').removeClass('col-md-9').addClass('col-md-12');
        }

        var wlsStrings = {$wlsLangJson|default:'{}' nofilter};
        var wlsActiveLang = '{$wlsActiveLang|default:'english'|escape:'javascript'}';
        var serviceId = Number('{$serviceid|default:0|escape:'javascript'}') || 0;
        var csrfToken = '{$token|escape:'javascript'}';
        var selectedTemplate = null;
        var vmStatusPollingInterval = null;
        var currentVMStatus = '{$vmInfo.vm_status|default:"unknown"|escape:'javascript'}';

        function escapeHtml(val) {
            if (val === null || val === undefined) return '';
            return String(val)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }
        
         
        var lockedStates = ['rebuild', 'rebuilding', 'creating', 'resetting', 'reset', 'rebooting', 'shutdown', 'stopping', 'starting', 'backup', 'snapshot', 'restore', 'updating'];
        
         
        
         
        function showLoading() {
            var overlay = document.getElementById('loadingOverlay');
            if (overlay) {
                overlay.classList.add('active');
            }
        }
        
         
        function hideLoading() {
            var overlay = document.getElementById('loadingOverlay');
            if (overlay) {
                overlay.classList.remove('active');
            }
        }
        
         
        function showNotification(message, type) {
            type = type || 'info';
            
             
            var existing = document.querySelector('.vps-notification');
            if (existing) existing.remove();
            
             
            var notification = document.createElement('div');
            notification.className = 'vps-notification vps-notification-' + type;
            var iconEl = document.createElement('i');
            iconEl.className = 'fas fa-' + (type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle');
            var textEl = document.createElement('span');
            textEl.textContent = String(message === undefined || message === null ? '' : message);
            notification.appendChild(iconEl);
            notification.appendChild(textEl);
            
             
            notification.style.cssText = 'position: fixed; top: 20px; right: 20px; padding: 15px 25px; border-radius: 8px; color: white; font-weight: 500; z-index: 10000; display: flex; align-items: center; gap: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); animation: slideIn 0.3s ease;';
            
            if (type === 'success') {
                notification.style.background = 'linear-gradient(135deg, #10b981, #059669)';
            } else if (type === 'error') {
                notification.style.background = 'linear-gradient(135deg, #ef4444, #dc2626)';
            } else {
                notification.style.background = 'linear-gradient(135deg, #3b82f6, #2563eb)';
            }
            
            document.body.appendChild(notification);
            
             
            setTimeout(function() {
                notification.style.opacity = '0';
                notification.style.transform = 'translateX(100px)';
                notification.style.transition = 'all 0.3s ease';
                setTimeout(function() {
                    notification.remove();
                }, 300);
            }, 4000);
        }
        
         
        document.addEventListener('DOMContentLoaded', function() {
            applyWlsFullWidthLayout();
            applyWlsTranslations();
            initTabs();
            initTemplateSelection();
            initRebuildConfirm();
            checkInitialVMLock();
            initProvisioningPoller();
        });

        var provPollTimer = null;
        function updateProvStepperUI(stage) {
            var tracker = document.getElementById('provStepsTracker');
            if (!tracker) return;
            var steps = tracker.querySelectorAll('.vps-prov-step');
            var stageIndex = stage === 'ready' ? 4 : (stage === 'installing' ? 3 : (stage === 'allocating' ? 2 : 1));
            steps.forEach(function(el) {
                var idx = parseInt(el.getAttribute('data-step') || '1', 10);
                el.classList.remove('done', 'active');
                if (idx < stageIndex || stageIndex === 4) {
                    el.classList.add('done');
                } else if (idx === stageIndex) {
                    el.classList.add('active');
                }
            });
        }

        function pollProvisioningStatus(manual) {
            var tracker = document.getElementById('provStepsTracker');
            if (!tracker || !serviceId) return;
            var btn = document.getElementById('btnCheckProvStatus');
            if (manual && btn) btn.disabled = true;

            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (manual && btn) btn.disabled = false;
                    if (xhr.status === 200) {
                        var resp = parseAjaxResponse(xhr);
                        if (resp && resp.success && resp.data) {
                            if (resp.data.stage) updateProvStepperUI(resp.data.stage);
                            if (resp.data.ready) {
                                if (provPollTimer) clearInterval(provPollTimer);
                                location.reload();
                                return;
                            }
                            if (manual) {
                                showNotification(wlsT('prov_still_working', 'Still provisioning...'), 'info');
                            }
                        }
                    }
                }
            };
            xhr.onerror = function() {
                if (manual && btn) btn.disabled = false;
            };
            xhr.send('customAction=getVMData&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }

        function initProvisioningPoller() {
            var tracker = document.getElementById('provStepsTracker');
            if (!tracker) return;
            if (provPollTimer) clearInterval(provPollTimer);
            provPollTimer = setInterval(function() {
                pollProvisioningStatus(false);
            }, 15000);
        }
        
         
        function wlsT(key, fallback) {
            if (wlsStrings && Object.prototype.hasOwnProperty.call(wlsStrings, key) && wlsStrings[key]) {
                return String(wlsStrings[key]);
            }
            return fallback !== undefined ? String(fallback) : String(key);
        }

        function applyWlsTranslations() {
            document.querySelectorAll('[data-lang]').forEach(function(el) {
                var key = el.getAttribute('data-lang');
                if (wlsStrings && Object.prototype.hasOwnProperty.call(wlsStrings, key) && wlsStrings[key]) {
                    el.textContent = wlsStrings[key];
                }
            });
        }
        
         
        var templatesLoaded = false;  
        
        function initTabs() {
            document.querySelectorAll('.vps-tab').forEach(function(tab) {
                tab.addEventListener('click', function() {
                    var tabName = this.getAttribute('data-tab');
                    
                     
                    document.querySelectorAll('.vps-tab').forEach(function(t) { t.classList.remove('active'); });
                    this.classList.add('active');
                    
                     
                    document.querySelectorAll('.vps-tab-content').forEach(function(c) { c.classList.remove('active'); });
                    document.getElementById('tab-' + tabName).classList.add('active');
                    
                     
                    if (tabName === 'rebuild' && !templatesLoaded) {
                        loadTemplates();
                    }
                    if (tabName === 'performance' && !wlsMetricsLoaded) {
                        loadClientVMMetrics(false);
                    }
                    if (tabName === 'snapshots' && !wlsSnapsLoaded) {
                        loadClientSnapshots(false);
                    }
                });
            });
        }

        {literal}
        var wlsSnapsLoaded = false;
        var wlsSnapsState = null;
        var wlsSnapPollTimer = null;

        function wlsSnapPost(customAction, extraBody, cb) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            xhr.onreadystatechange = function() {
                if (xhr.readyState !== 4) return;
                var parsed = null;
                try { parsed = JSON.parse(xhr.responseText); } catch (e) {}
                cb(xhr.status, parsed);
            };
            var body = 'customAction=' + encodeURIComponent(customAction) + '&ajax=1&token=' + encodeURIComponent(csrfToken);
            if (extraBody) body += '&' + extraBody;
            xhr.send(body);
        }

        function loadClientSnapshots(forceRefresh) {
            var root = document.getElementById('wlsClientSnapshotsRoot');
            if (!root) return;
            var btn = document.getElementById('wlsClientSnapRefreshBtn');
            if (btn) { btn.disabled = true; var ic = btn.querySelector('i'); if (ic) ic.classList.add('fa-spin'); }
            if (!wlsSnapsLoaded || forceRefresh) {
                root.innerHTML = '<div style="text-align:center;padding:46px 20px;color:#64748b;background:#fff;border:1px solid var(--vps-border);border-radius:16px;"><i class="fas fa-spinner fa-spin" style="font-size:1.7rem;color:#6366f1;"></i></div>';
            }
            wlsSnapPost('listSnapshots', 'force=' + (forceRefresh ? '1' : '0'), function(status, resp) {
                if (btn) { btn.disabled = false; var ic2 = btn.querySelector('i'); if (ic2) ic2.classList.remove('fa-spin'); }
                if (status === 200 && resp && resp.success && resp.data) {
                    wlsSnapsLoaded = true;
                    wlsSnapsState = resp.data;
                    renderClientSnapshots(resp.data);
                } else {
                    root.innerHTML = '<div style="text-align:center;padding:42px 20px;color:#ef4444;background:#fff;border:1px solid var(--vps-border);border-radius:16px;">'
                        + '<i class="fas fa-exclamation-triangle" style="font-size:1.4rem;display:block;margin-bottom:8px;"></i>'
                        + '<div style="margin-bottom:12px;font-weight:600;">' + escapeHtml((resp && resp.error) || wlsStrings.snap_load_error || 'Unable to load snapshots.') + '</div>'
                        + '<button type="button" class="wls-metrics-refresh-btn" onclick="loadClientSnapshots(true)"><i class="fas fa-redo"></i> ' + escapeHtml(wlsStrings.metrics_retry || 'Retry') + '</button>'
                        + '</div>';
                }
            });
        }

        function renderClientSnapshots(d) {
            var root = document.getElementById('wlsClientSnapshotsRoot');
            var quota = d.quota || { used: 0, limit: 1, remaining: 1 };
            var perms = d.permissions || {};
            var list = d.snapshots || [];

            var pct = quota.limit > 0 ? Math.min(100, Math.round((quota.used / quota.limit) * 100)) : 100;
            var qText = document.getElementById('wlsSnapQuotaText');
            var qFill = document.getElementById('wlsSnapQuotaFill');
            var qRem = document.getElementById('wlsSnapRemainingText');
            if (qText) qText.textContent = quota.used + ' ' + (wlsStrings.snap_used_of || 'used of') + ' ' + quota.limit;
            if (qFill) {
                qFill.style.width = pct + '%';
                qFill.classList.toggle('full', quota.remaining <= 0);
            }
            if (qRem) qRem.textContent = quota.remaining + ' ' + (wlsStrings.snap_remaining || 'remaining');

            var createBtn = document.getElementById('wlsClientSnapCreateBtn');
            var upgBtn = document.getElementById('wlsClientSnapUpgradeBtn');
            var permBanner = document.getElementById('wlsSnapPermBanner');
            var quotaBanner = document.getElementById('wlsSnapQuotaBanner');

            if (permBanner) permBanner.style.display = !perms.write_supported ? 'flex' : 'none';
            if (quotaBanner) quotaBanner.style.display = (perms.can_create && quota.remaining <= 0) ? 'flex' : 'none';
            if (createBtn) {
                createBtn.style.display = perms.can_create ? 'inline-flex' : 'none';
                createBtn.disabled = !quota.can_create_more;
            }
            if (upgBtn) {
                upgBtn.style.display = (perms.can_create && quota.remaining <= 0) ? 'inline-flex' : 'none';
            }

            if (!list.length) {
                root.innerHTML = '<div style="text-align:center;padding:52px 24px;background:#fff;border:1px solid var(--vps-border);border-radius:16px;">'
                    + '<div style="width:54px;height:54px;border-radius:16px;background:#eef2ff;color:#6366f1;display:inline-flex;align-items:center;justify-content:center;font-size:1.4rem;margin-bottom:12px;"><i class="fas fa-camera"></i></div>'
                    + '<h4 style="margin:0 0 6px;font-size:1rem;font-weight:700;color:#0f172a;">' + escapeHtml(wlsStrings.snap_empty_title || 'No Snapshots Yet') + '</h4>'
                    + '<p style="margin:0;font-size:0.84rem;color:#64748b;max-width:440px;margin-left:auto;margin-right:auto;">' + escapeHtml(wlsStrings.snap_empty_desc || 'Create your first snapshot.') + '</p>'
                    + '</div>';
                return;
            }

            var html = '<div class="wls-snap-list">';
            for (var i = 0; i < list.length; i++) {
                var s = list[i];
                var badges = '';
                if (s.is_current_parent) {
                    badges += '<span class="wls-snap-badge wls-snap-badge-info">' + escapeHtml(wlsStrings.snap_latest_badge || 'Active Parent') + '</span>';
                }
                if (s.vmstate) {
                    badges += '<span class="wls-snap-badge wls-snap-badge-ram"><i class="fas fa-memory" style="margin-right:3px;"></i>' + escapeHtml(wlsStrings.snap_ram_badge || 'RAM Included') + '</span>';
                }
                var acts = '';
                if (perms.can_rollback) {
                    acts += '<button type="button" class="wls-snap-btn-restore" onclick="restoreClientSnapshot(\'' + escapeHtml(s.name).replace(/'/g, "\\'") + '\')"' + (d.vm_locked ? ' disabled' : '') + '><i class="fas fa-history"></i> ' + escapeHtml(wlsStrings.snap_restore_btn || 'Restore') + '</button>';
                }
                if (perms.can_delete) {
                    acts += '<button type="button" class="wls-snap-btn-delete" onclick="deleteClientSnapshot(\'' + escapeHtml(s.name).replace(/'/g, "\\'") + '\')"' + (d.vm_locked ? ' disabled' : '') + '><i class="fas fa-trash-alt"></i> ' + escapeHtml(wlsStrings.snap_delete_btn || 'Delete') + '</button>';
                }
                html += '<div class="wls-snap-item">'
                    + '<div class="wls-snap-item-left">'
                    + '  <div class="wls-snap-item-icon"><i class="fas fa-camera"></i></div>'
                    + '  <div style="min-width:0;">'
                    + '    <div class="wls-snap-name"><span>' + escapeHtml(s.name) + '</span>' + badges + '</div>'
                    + '    <div class="wls-snap-meta"><i class="far fa-clock" style="margin-right:4px;"></i>' + escapeHtml(s.snaptime_iso || '—')
                    + (s.description ? (' &bull; ' + escapeHtml(s.description)) : '')
                    + '    </div>'
                    + '  </div>'
                    + '</div>'
                    + (acts ? ('<div class="wls-snap-actions">' + acts + '</div>') : '')
                    + '</div>';
            }
            html += '</div>';
            root.innerHTML = html;
        }

        function openCreateSnapModal() {
            var now = new Date();
            function p2(n) { return n < 10 ? '0' + n : String(n); }
            var defName = 'snap-' + now.getFullYear() + p2(now.getMonth() + 1) + p2(now.getDate()) + '-' + p2(now.getHours()) + p2(now.getMinutes());
            var inp = document.getElementById('wlsSnapNameInput');
            var desc = document.getElementById('wlsSnapDescInput');
            var ramCb = document.getElementById('wlsSnapRamCb');
            var ramWrap = document.getElementById('wlsSnapRamWrap');
            if (inp) inp.value = defName;
            if (desc) desc.value = '';
            if (ramCb) ramCb.checked = false;
            if (ramWrap) ramWrap.style.display = (wlsSnapsState && wlsSnapsState.supports_vmstate) ? '' : 'none';
            var modal = document.getElementById('wlsCreateSnapModal');
            if (modal) modal.classList.add('open');
        }

        function closeCreateSnapModal() {
            var modal = document.getElementById('wlsCreateSnapModal');
            if (modal) modal.classList.remove('open');
        }

        function startClientSnapTaskPoll(taskId) {
            var banner = document.getElementById('wlsSnapTaskBanner');
            if (banner) banner.style.display = 'flex';
            if (wlsSnapPollTimer) clearInterval(wlsSnapPollTimer);
            if (!taskId) {
                setTimeout(function() {
                    if (banner) banner.style.display = 'none';
                    loadClientSnapshots(true);
                }, 2000);
                return;
            }
            var attempts = 0;
            wlsSnapPollTimer = setInterval(function() {
                attempts++;
                wlsSnapPost('getSnapshotTask', 'task_id=' + encodeURIComponent(taskId), function(st, resp) {
                    if (attempts > 45 || (resp && resp.success && resp.data && resp.data.done)) {
                        clearInterval(wlsSnapPollTimer);
                        wlsSnapPollTimer = null;
                        if (banner) banner.style.display = 'none';
                        if (resp && resp.data && resp.data.error_summary) {
                            alert(resp.data.error_summary);
                        }
                        loadClientSnapshots(true);
                    }
                });
            }, 2200);
        }

        function submitCreateSnapshot() {
            var name = (document.getElementById('wlsSnapNameInput').value || '').trim();
            var desc = (document.getElementById('wlsSnapDescInput').value || '').trim();
            var ram = document.getElementById('wlsSnapRamCb') && document.getElementById('wlsSnapRamCb').checked ? '1' : '0';
            if (!/^[a-zA-Z][a-zA-Z0-9_-]{1,39}$/.test(name)) {
                alert(wlsStrings.snap_name_hint || 'Invalid snapshot name.');
                return;
            }
            var btn = document.getElementById('wlsConfirmCreateSnapBtn');
            if (btn) btn.disabled = true;
            wlsSnapPost('createSnapshot', 'snapname=' + encodeURIComponent(name) + '&description=' + encodeURIComponent(desc) + '&vmstate=' + ram, function(st, resp) {
                if (btn) btn.disabled = false;
                if (st === 200 && resp && resp.success) {
                    closeCreateSnapModal();
                    startClientSnapTaskPoll((resp.data && resp.data.task_id) || '');
                } else {
                    alert((resp && resp.error) || 'Failed to create snapshot');
                }
            });
        }

        function restoreClientSnapshot(snapName) {
            var msg = (wlsStrings.snap_confirm_restore || 'Restore server to snapshot "%s"?').replace('%s', snapName);
            if (!window.confirm(msg)) return;
            wlsSnapPost('rollbackSnapshot', 'snapname=' + encodeURIComponent(snapName), function(st, resp) {
                if (st === 200 && resp && resp.success) {
                    startClientSnapTaskPoll((resp.data && resp.data.task_id) || '');
                } else {
                    alert((resp && resp.error) || 'Snapshot restore failed');
                }
            });
        }

        function deleteClientSnapshot(snapName) {
            var msg = (wlsStrings.snap_confirm_delete || 'Delete snapshot "%s"?').replace('%s', snapName);
            if (!window.confirm(msg)) return;
            wlsSnapPost('deleteSnapshot', 'snapname=' + encodeURIComponent(snapName), function(st, resp) {
                if (st === 200 && resp && resp.success) {
                    startClientSnapTaskPoll((resp.data && resp.data.task_id) || '');
                } else {
                    alert((resp && resp.error) || 'Snapshot delete failed');
                }
            });
        }
        {/literal}

        {literal}
        var wlsMetricsLoaded = false;
        var wlsMetricsTf = 'hour';
        var wlsMetricsCf = 'AVERAGE';
        var wlsMetricsTimer = null;
        var wlsMetricsBusy = false;

        function setClientMetricsTf(tf) {
            wlsMetricsTf = tf;
            document.querySelectorAll('#wlsClientTfPills .wls-tf-pill').forEach(function(b) {
                b.classList.toggle('active', b.getAttribute('data-tf') === tf);
            });
            loadClientVMMetrics(true);
        }

        function setClientMetricsCf(cf) {
            wlsMetricsCf = cf;
            document.querySelectorAll('#wlsClientCfPills .wls-tf-pill').forEach(function(b) {
                b.classList.toggle('active', b.getAttribute('data-cf') === cf);
            });
            loadClientVMMetrics(true);
        }

        function toggleClientMetricsAuto(enabled) {
            if (wlsMetricsTimer) {
                clearInterval(wlsMetricsTimer);
                wlsMetricsTimer = null;
            }
            if (enabled) {
                wlsMetricsTimer = setInterval(function() {
                    var perfTab = document.getElementById('tab-performance');
                    if (perfTab && perfTab.classList.contains('active') && !document.hidden) {
                        loadClientVMMetrics(false);
                    }
                }, 30000);
            }
        }

        function loadClientVMMetrics(showSpinner) {
            var root = document.getElementById('wlsClientMetricsRoot');
            if (!root || wlsMetricsBusy) return;
            wlsMetricsBusy = true;
            var btn = document.getElementById('wlsClientMetricsRefreshBtn');
            if (btn) {
                btn.disabled = true;
                var ic = btn.querySelector('i');
                if (ic) ic.classList.add('fa-spin');
            }
            if (showSpinner || !wlsMetricsLoaded) {
                root.innerHTML = '<div style="text-align:center;padding:56px 20px;color:#64748b;background:#fff;border:1px solid var(--vps-border);border-radius:16px;"><i class="fas fa-spinner fa-spin" style="font-size:1.8rem;color:#6366f1;"></i></div>';
            }

            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            xhr.onreadystatechange = function() {
                if (xhr.readyState !== 4) return;
                wlsMetricsBusy = false;
                if (btn) {
                    btn.disabled = false;
                    var ic2 = btn.querySelector('i');
                    if (ic2) ic2.classList.remove('fa-spin');
                }
                if (xhr.status === 200) {
                    try {
                        var resp = JSON.parse(xhr.responseText);
                        if (resp && resp.success && resp.data && window.WlsMetricsCharts) {
                            wlsMetricsLoaded = true;
                            window.WlsMetricsCharts.renderDashboard(root, resp.data, {
                                theme: 'light',
                                labels: {
                                    cpu: wlsStrings.metrics_cpu || 'CPU Usage',
                                    memory: wlsStrings.metrics_memory || 'Memory Usage',
                                    network: wlsStrings.metrics_network || 'Network Traffic',
                                    diskio: wlsStrings.metrics_diskio || 'Disk I/O',
                                    inbound: wlsStrings.metrics_inbound || 'Inbound',
                                    outbound: wlsStrings.metrics_outbound || 'Outbound',
                                    read: wlsStrings.metrics_read || 'Read',
                                    write: wlsStrings.metrics_write || 'Write',
                                    avg: wlsStrings.metrics_avg || 'Avg',
                                    peak: wlsStrings.metrics_peak || 'Peak',
                                    current: wlsStrings.metrics_current || 'Live',
                                    total: wlsStrings.metrics_total || 'Total',
                                    noData: wlsStrings.metrics_no_data || 'No telemetry data'
                                }
                            });
                            return;
                        }
                    } catch (e) {}
                }
                root.innerHTML = '<div style="text-align:center;padding:42px 20px;color:#ef4444;background:#fff;border:1px solid var(--vps-border);border-radius:16px;">'
                    + '<i class="fas fa-exclamation-triangle" style="font-size:1.5rem;margin-bottom:10px;display:block;"></i>'
                    + '<div style="margin-bottom:14px;font-weight:600;">' + escapeHtml(wlsStrings.metrics_error || 'Unable to load performance graphs.') + '</div>'
                    + '<button type="button" class="wls-metrics-refresh-btn" onclick="loadClientVMMetrics(true)"><i class="fas fa-redo"></i> ' + escapeHtml(wlsStrings.metrics_retry || 'Retry') + '</button>'
                    + '</div>';
            };
            xhr.send('customAction=getVMMetrics&ajax=1&timeframe=' + encodeURIComponent(wlsMetricsTf) + '&cf=' + encodeURIComponent(wlsMetricsCf) + '&token=' + encodeURIComponent(csrfToken));
        }
        {/literal}
        
         
        function loadTemplates() {
            var container = document.getElementById('os-templates');
            if (!container) return;
            
             
            container.innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--vps-primary);"></i><br><br>Loading templates...</div>';
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response.success) {
                                templatesLoaded = true;
                                renderTemplates(response.linux || {}, response.windows || {});
                            } else {
                                container.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#ef4444;">' + escapeHtml(response.error || 'Failed to load templates') + '</div>';
                            }
                        } catch (e) {
                            container.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#ef4444;">Error loading templates</div>';
                        }
                    } else {
                        container.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#ef4444;">Failed to load templates (HTTP ' + xhr.status + ')</div>';
                    }
                }
            };
            xhr.onerror = function() {
                container.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#ef4444;">Network error while loading templates</div>';
            };
            
            xhr.send('customAction=getTemplates&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }
        
         
        function renderTemplates(linuxFamilies, windowsFamilies) {
            var container = document.getElementById('os-templates');
            if (!container) return;
            
            var html = '';
            
             
            var linuxCount = Object.keys(linuxFamilies).length;
            if (linuxCount > 0) {
                html += '<div style="grid-column:1/-1;margin-bottom:5px;">';
                html += '<h4 style="color:var(--vps-gray);font-size:0.85rem;margin:0;display:flex;align-items:center;gap:8px;text-transform:uppercase;letter-spacing:0.5px;">';
                html += '<i class="fab fa-linux"></i> Linux';
                html += '</h4></div>';
                
                for (var familyKey in linuxFamilies) {
                    var family = linuxFamilies[familyKey];
                    html += renderFamilyCard(familyKey, family);
                }
            }
            
             
            var windowsCount = Object.keys(windowsFamilies).length;
            if (windowsCount > 0) {
                html += '<div style="grid-column:1/-1;margin:15px 0 5px 0;">';
                html += '<h4 style="color:var(--vps-gray);font-size:0.85rem;margin:0;display:flex;align-items:center;gap:8px;text-transform:uppercase;letter-spacing:0.5px;">';
                html += '<i class="fab fa-windows" style="color:#0078D4;"></i> Windows';
                html += '</h4></div>';
                
                for (var familyKey in windowsFamilies) {
                    var family = windowsFamilies[familyKey];
                    html += renderFamilyCard(familyKey, family);
                }
            }
            
            if (linuxCount === 0 && windowsCount === 0) {
                html = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--vps-gray);">';
                html += '<i class="fas fa-cloud-download-alt" style="font-size:3rem;margin-bottom:15px;opacity:0.5;"></i>';
                html += '<p>No templates available. Please contact support.</p>';
                html += '</div>';
            }
            
            container.innerHTML = html;
        }
        
         
        function renderFamilyCard(familyKey, family) {
            var safeColor = (family && typeof family.color === 'string' && /^#[0-9a-fA-F]{ldelim}3,8{rdelim}$/.test(family.color)) ? family.color : '#6366f1';
            var safeIcon = (family && typeof family.icon === 'string' && /^[a-zA-Z0-9 _-]+$/.test(family.icon)) ? family.icon : 'fab fa-linux';
            var html = '';
            html += '<div class="vps-os-family-card" data-family="' + escapeHtml(familyKey) + '" onclick="selectOSFamily(this)">';
            html += '<div class="vps-os-family-icon" style="background: linear-gradient(135deg, ' + safeColor + '20, ' + safeColor + '10);">';
            html += '<i class="' + safeIcon + '" style="color:' + safeColor + ';font-size:1.8rem;"></i>';
            html += '</div>';
            html += '<div class="vps-os-family-info">';
            html += '<div class="vps-os-family-name">' + escapeHtml(family ? family.name : '') + '</div>';
            html += '<select class="vps-os-version-select" onchange="selectVersion(this)" onclick="event.stopPropagation()">';
            html += '<option value="">Select version...</option>';
            if (family && Array.isArray(family.versions)) {
                family.versions.forEach(function(version) {
                    html += '<option value="' + escapeHtml(version.id) + '">' + escapeHtml(version.name) + '</option>';
                });
            }
            html += '</select>';
            html += '</div>';
            html += '<div class="vps-os-family-check"><i class="fas fa-check-circle"></i></div>';
            html += '</div>';
            return html;
        }
        
         
        function getOSIcon(family) {
            var f = family.toLowerCase();
            if (f.indexOf('windows') !== -1) return 'fab fa-windows';
            if (f.indexOf('ubuntu') !== -1) return 'fab fa-ubuntu';
            if (f.indexOf('centos') !== -1) return 'fab fa-centos';
            if (f.indexOf('debian') !== -1) return 'fab fa-linux';
            if (f.indexOf('alma') !== -1) return 'fab fa-redhat';
            if (f.indexOf('rocky') !== -1) return 'fab fa-fedora';
            if (f.indexOf('fedora') !== -1) return 'fab fa-fedora';
            return 'fab fa-linux';
        }
        
         
         
        function initTemplateSelection() {
             
        }
        
         
        function selectOSFamily(card) {
             
            document.querySelectorAll('.vps-os-family-card').forEach(function(c) {
                c.classList.remove('selected');
                 
                if (c !== card) {
                    var select = c.querySelector('.vps-os-version-select');
                    if (select) select.selectedIndex = 0;
                }
            });
            
             
            card.classList.add('selected');
            
             
            var select = card.querySelector('.vps-os-version-select');
            if (select && select.value) {
                selectedTemplate = select.value;
                document.getElementById('selected-template-id').value = selectedTemplate;
            } else {
                selectedTemplate = null;
                document.getElementById('selected-template-id').value = '';
            }
            
            checkRebuildButton();
        }
        
         
        function selectVersion(selectElement) {
            var card = selectElement.closest('.vps-os-family-card');
            
             
            document.querySelectorAll('.vps-os-family-card').forEach(function(c) {
                if (c !== card) {
                    c.classList.remove('selected');
                    var select = c.querySelector('.vps-os-version-select');
                    if (select) select.selectedIndex = 0;
                }
            });
            
             
            card.classList.add('selected');
            
             
            selectedTemplate = selectElement.value || null;
            document.getElementById('selected-template-id').value = selectedTemplate || '';
            
            checkRebuildButton();
        }
        
         
        function initRebuildConfirm() {
            var checkbox = document.getElementById('rebuild-confirm');
            if (checkbox) {
                checkbox.addEventListener('change', checkRebuildButton);
            }
        }
        
        function checkRebuildButton() {
            var checkbox = document.getElementById('rebuild-confirm');
            var btn = document.getElementById('rebuild-btn');
            if (btn) {
                var shouldEnable = checkbox && checkbox.checked && selectedTemplate;
                btn.disabled = !shouldEnable;
            }
        }
        
         
        
         
        var vmStatusPollInFlight = false;
        var vmStatusPollErrors = 0;
        var vmOpStartedAt = null;
        var vmOpElapsedInterval = null;

        function getOpTitle(status) {
            var map = {
                'rebuild': wlsT('op_rebuilding', 'Rebuilding Server'),
                'rebuilding': wlsT('op_rebuilding', 'Rebuilding Server'),
                'creating': wlsT('op_creating', 'Creating Server'),
                'resetting': wlsT('op_resetting', 'Resetting Server'),
                'reset': wlsT('op_resetting', 'Resetting Server'),
                'rebooting': wlsT('op_rebooting', 'Rebooting Server'),
                'shutdown': wlsT('op_stopping', 'Stopping Server'),
                'stopping': wlsT('op_stopping', 'Stopping Server'),
                'starting': wlsT('op_starting', 'Starting Server'),
                'backup': wlsT('op_backup', 'Backup in Progress'),
                'snapshot': wlsT('op_snapshot', 'Snapshot in Progress'),
                'restore': wlsT('op_restore', 'Restore in Progress'),
                'updating': wlsT('op_updating', 'Updating Server')
            };
            return map[status] || wlsT('op_processing', 'Server Operation in Progress');
        }

        function setConflictingControlsDisabled(disabled) {
            var selectors = [
                '.vps-power-btn[data-action="start"]',
                '.vps-power-btn[data-action="stop"]',
                '.vps-power-btn[data-action="reboot"]',
                '.vps-power-btn[data-action="shutdown"]',
                '.vps-power-btn[data-action="reset"]',
                '#rebuild-btn'
            ];
            selectors.forEach(function(sel) {
                var nodes = document.querySelectorAll(sel);
                for (var i = 0; i < nodes.length; i++) {
                    if (disabled) {
                        nodes[i].classList.add('vps-op-disabled');
                        nodes[i].setAttribute('disabled', 'disabled');
                    } else {
                        nodes[i].classList.remove('vps-op-disabled');
                        if (nodes[i].id !== 'rebuild-btn') {
                            nodes[i].removeAttribute('disabled');
                        } else {
                            checkRebuildButton();
                        }
                    }
                }
            });
        }

        function updateOpElapsedTimer() {
            var el = document.getElementById('opBannerElapsed');
            if (!el || !vmOpStartedAt) return;
            var sec = Math.max(0, Math.floor((Date.now() - vmOpStartedAt) / 1000));
            var mm = String(Math.floor(sec / 60));
            var ss = String(sec % 60);
            if (mm.length < 2) mm = '0' + mm;
            if (ss.length < 2) ss = '0' + ss;
            el.textContent = mm + ':' + ss;
        }

        function checkInitialVMLock() {
            var st = String(currentVMStatus || '').toLowerCase().trim();
            if (lockedStates.indexOf(st) !== -1) {
                showVMLock(st);
                startVMStatusPolling();
            }
        }

        function showVMLock(status) {
            var st = String(status || 'processing').toLowerCase().trim();
            var banner = document.getElementById('vmOperationBanner');
            var titleEl = document.getElementById('opBannerTitle');
            var statusEl = document.getElementById('opBannerStatusText');
            var warnEl = document.getElementById('opBannerWarning');

            if (banner) {
                banner.classList.add('active');
                if (titleEl) titleEl.textContent = getOpTitle(st);
                if (statusEl) {
                    var localizedStatus = wlsT('status_' + st, st.charAt(0).toUpperCase() + st.slice(1));
                    statusEl.textContent = wlsT('op_status_prefix', 'Status') + ': ' + localizedStatus;
                }
                if (warnEl) warnEl.classList.remove('active');
            }

            // Update hero status badge visually without blocking page navigation
            var heroBadge = document.querySelector('.vps-status-badge');
            if (heroBadge) {
                heroBadge.classList.remove('running', 'stopped');
                heroBadge.classList.add('pending');
                var heroText = heroBadge.querySelector('span[data-lang]');
                if (heroText) {
                    heroText.textContent = wlsT('status_' + st, st.charAt(0).toUpperCase() + st.slice(1));
                }
            }

            setConflictingControlsDisabled(true);

            if (!vmOpStartedAt) {
                vmOpStartedAt = Date.now();
            }
            updateOpElapsedTimer();
            if (vmOpElapsedInterval) {
                clearInterval(vmOpElapsedInterval);
            }
            vmOpElapsedInterval = setInterval(updateOpElapsedTimer, 1000);
        }

        function hideVMLock() {
            var banner = document.getElementById('vmOperationBanner');
            if (banner) {
                banner.classList.remove('active');
            }
            setConflictingControlsDisabled(false);

            if (vmStatusPollingInterval) {
                clearInterval(vmStatusPollingInterval);
                vmStatusPollingInterval = null;
            }
            if (vmOpElapsedInterval) {
                clearInterval(vmOpElapsedInterval);
                vmOpElapsedInterval = null;
            }
            vmOpStartedAt = null;
            vmStatusPollErrors = 0;
        }

        function startVMStatusPolling() {
            if (vmStatusPollingInterval) {
                clearInterval(vmStatusPollingInterval);
            }
            vmStatusPollErrors = 0;

            vmStatusPollingInterval = setInterval(function() {
                checkVMStatusFromAPI(false);
            }, 6000);

            setTimeout(function() {
                checkVMStatusFromAPI(false);
            }, 3000);
        }

        function showOpPollWarning(showRefresh) {
            var warnEl = document.getElementById('opBannerWarning');
            var refreshBtn = document.getElementById('opBannerRefreshBtn');
            if (warnEl) warnEl.classList.add('active');
            if (refreshBtn && showRefresh) refreshBtn.style.display = 'inline-flex';
        }

        function checkVMStatusFromAPI(manual) {
            if (vmStatusPollInFlight) return;
            vmStatusPollInFlight = true;

            var checkBtn = document.getElementById('opBannerCheckBtn');
            var checkLabel = document.getElementById('opBannerCheckLabel');
            if (manual && checkBtn) {
                checkBtn.disabled = true;
                if (checkLabel) checkLabel.textContent = wlsT('op_checking', 'Checking...');
            }

            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.timeout = 15000;
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);

            function finishPoll() {
                vmStatusPollInFlight = false;
                if (checkBtn) {
                    checkBtn.disabled = false;
                    if (checkLabel) checkLabel.textContent = wlsT('op_check_now', 'Check Status');
                }
            }

            xhr.onreadystatechange = function() {
                if (xhr.readyState !== 4) return;
                finishPoll();

                if (xhr.status === 200) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response && response.success) {
                            vmStatusPollErrors = 0;
                            var warnEl = document.getElementById('opBannerWarning');
                            if (warnEl) warnEl.classList.remove('active');

                            var st = String(response.vm_status || 'unknown').toLowerCase().trim();
                            currentVMStatus = st;

                            if (lockedStates.indexOf(st) !== -1) {
                                var titleEl = document.getElementById('opBannerTitle');
                                var statusEl = document.getElementById('opBannerStatusText');
                                if (titleEl) titleEl.textContent = getOpTitle(st);
                                if (statusEl) {
                                    var locSt = wlsT('status_' + st, st.charAt(0).toUpperCase() + st.slice(1));
                                    statusEl.textContent = wlsT('op_status_prefix', 'Status') + ': ' + locSt;
                                }
                            } else {
                                hideVMLock();
                                showNotification(wlsT('op_completed', 'Operation completed! Refreshing dashboard...'), 'success');
                                setTimeout(function() {
                                    location.reload();
                                }, 1200);
                            }
                            return;
                        }
                    } catch (e) {
                        // Fall through to error counter below
                    }
                }

                vmStatusPollErrors++;
                if (xhr.status === 403 || vmStatusPollErrors >= 3 || manual) {
                    showOpPollWarning(true);
                }
            };

            xhr.ontimeout = function() {
                finishPoll();
                vmStatusPollErrors++;
                if (vmStatusPollErrors >= 3 || manual) {
                    showOpPollWarning(true);
                }
            };

            xhr.onerror = function() {
                finishPoll();
                vmStatusPollErrors++;
                if (vmStatusPollErrors >= 3 || manual) {
                    showOpPollWarning(true);
                }
            };

            xhr.send('customAction=getVMStatus&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }
        
        var pendingPowerAction = null;

        function parseAjaxResponse(xhr) {
            if (!xhr.responseText || xhr.responseText.trim() === '') {
                return { parseError: true, message: 'Empty response' };
            }
            try {
                return JSON.parse(xhr.responseText);
            } catch (e) {
                var text = xhr.responseText.trim();
                if (text.indexOf('<') === 0) {
                    return { parseError: true, message: 'Unexpected server response' };
                }
                return { parseError: true, message: 'Invalid JSON response' };
            }
        }

        function closePowerConfirmModal() {
            var modal = document.getElementById('powerConfirmModal');
            if (modal) modal.classList.remove('active');
            pendingPowerAction = null;
        }

        function confirmPowerAction() {
            if (!pendingPowerAction) return;
            var action = pendingPowerAction;
            closePowerConfirmModal();
            executeVmAction(action);
        }

        function vmAction(action) {
            var messages = {
                stop: wlsT('power_confirm_stop'),
                reboot: wlsT('power_confirm_reboot'),
                shutdown: wlsT('power_confirm_shutdown'),
                reset: wlsT('power_confirm_reset'),
                start: wlsT('power_confirm_start')
            };

            pendingPowerAction = action;
            var modal = document.getElementById('powerConfirmModal');
            var msg = document.getElementById('power-confirm-message');
            if (msg) msg.textContent = messages[action] || wlsT('confirm_action');
            if (modal) modal.classList.add('active');
        }

        function executeVmAction(action) {
            showLoading();

            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);

            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    hideLoading();
                    if (xhr.status === 200) {
                        var response = parseAjaxResponse(xhr);
                        if (response.parseError) {
                            showNotification(response.message || wlsT('action_error'), 'error');
                            return;
                        }
                        if (response.success) {
                            showNotification(wlsT('action_success'), 'success');
                            setTimeout(function() { location.reload(); }, 2000);
                        } else {
                            showNotification(response.error || wlsT('action_error'), 'error');
                        }
                    } else {
                        showNotification(wlsT('action_error'), 'error');
                    }
                }
            };

            xhr.onerror = function() {
                hideLoading();
                showNotification(wlsT('action_error'), 'error');
            };

            xhr.send('customAction=' + encodeURIComponent(action) + '&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }

        function openConsole() {
            var consoleWin = window.open('about:blank', '_blank');
            if (consoleWin) {
                try { consoleWin.opener = null; } catch (e) {}
            }
            showLoading();

            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);

            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    hideLoading();
                    if (xhr.status === 200) {
                        var response = parseAjaxResponse(xhr);
                        if (response.parseError) {
                            if (consoleWin && !consoleWin.closed) consoleWin.close();
                            showNotification(response.message || wlsT('console_error'), 'error');
                            return;
                        }
                        if (response.success && response.url) {
                            if (consoleWin && !consoleWin.closed) {
                                consoleWin.location.replace(response.url);
                            } else {
                                var opened = window.open(response.url, '_blank', 'noopener,noreferrer');
                                if (!opened) {
                                    window.location.href = response.url;
                                }
                            }
                            showNotification(wlsT('console_opening'), 'success');
                        } else {
                            if (consoleWin && !consoleWin.closed) consoleWin.close();
                            showNotification(response.error || wlsT('console_error'), 'error');
                        }
                    } else {
                        if (consoleWin && !consoleWin.closed) consoleWin.close();
                        showNotification(wlsT('console_error'), 'error');
                    }
                }
            };

            xhr.onerror = function() {
                hideLoading();
                if (consoleWin && !consoleWin.closed) consoleWin.close();
                showNotification(wlsT('console_error'), 'error');
            };

            xhr.send('customAction=getConsole&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }
        
         
        function rebuildVM() {
            if (!selectedTemplate) {
                showNotification('Please select an operating system', 'error');
                return;
            }
            
             
            showLoading();
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    hideLoading();
                    if (xhr.status === 200) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response.success) {
                                showNotification(wlsT('rebuild_started', 'Rebuild started successfully'), 'success');
                                currentVMStatus = response.vm_status || 'rebuilding';
                                showVMLock(currentVMStatus);
                                startVMStatusPolling();
                                var opBanner = document.getElementById('vmOperationBanner');
                                if (opBanner && typeof opBanner.scrollIntoView === 'function') {
                                    opBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                                }
                            } else {
                                showNotification(response.error || 'Rebuild failed', 'error');
                            }
                        } catch (e) {
                            showNotification('Error processing response', 'error');
                        }
                    } else {
                        showNotification('Request failed', 'error');
                    }
                }
            };
            
            xhr.onerror = function() {
                hideLoading();
                showNotification('Network error', 'error');
            };
            
            xhr.send('customAction=rebuild&template=' + encodeURIComponent(selectedTemplate) + '&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }
        
         
        function syncVMData() {
            var btn = document.getElementById('sync-vm-btn');
            if (btn) {
                btn.disabled = true;
                btn.classList.add('syncing');
            }

            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);

            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (btn) {
                        btn.disabled = false;
                        btn.classList.remove('syncing');
                    }

                    if (xhr.status === 200) {
                        var response = parseAjaxResponse(xhr);
                        if (response.parseError) {
                            showNotification(response.message || wlsT('sync_failed'), 'error');
                            return;
                        }
                        if (response.success) {
                            showNotification(wlsT('sync_success'), 'success');
                            setTimeout(function() { location.reload(); }, 1000);
                        } else {
                            showNotification(response.error || wlsT('sync_failed'), 'error');
                        }
                    } else {
                        showNotification(wlsT('sync_failed'), 'error');
                    }
                }
            };

            xhr.onerror = function() {
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('syncing');
                }
                showNotification(wlsT('action_error'), 'error');
            };

            xhr.send('customAction=syncVMData&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }
        
         
        function updateRDNS(ip) {
             
            var input = document.querySelector('.rdns-input[data-ip="' + ip + '"]');
            if (!input) {
                 
                input = document.getElementById('rdns-input');
            }
            
            if (!input) {
                showNotification('Could not find rDNS input for ' + ip, 'error');
                return;
            }
            
            var rdns = input.value.trim();
            
            if (!rdns) {
                showNotification('Please enter a hostname for ' + ip, 'error');
                return;
            }
            
            showLoading();
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    hideLoading();
                    if (xhr.status === 200) {
                        var response = parseAjaxResponse(xhr);
                        if (response.parseError) {
                            showNotification(response.message || wlsT('action_error'), 'error');
                            return;
                        }
                        if (response.success) {
                            showNotification('rDNS updated for ' + ip + ': ' + rdns, 'success');
                        } else {
                            showNotification(response.error || 'Failed to update rDNS', 'error');
                        }
                    } else {
                        showNotification('Failed to update rDNS for ' + ip, 'error');
                    }
                }
            };
            xhr.onerror = function() {
                hideLoading();
                showNotification(wlsT('action_error'), 'error');
            };
            
            xhr.send('customAction=updateRDNS&rdns=' + encodeURIComponent(rdns) + '&ip=' + encodeURIComponent(ip) + '&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }
        
         
        function updateLabel() {
            var label = document.getElementById('server-label').value;
            
            if (!label || label.trim() === '') {
                showNotification('Please enter a hostname', 'error');
                return;
            }
            
            showLoading();
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    hideLoading();
                    if (xhr.status === 200) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response.success) {
                                location.reload();
                            } else {
                                showNotification(response.error || 'Failed to update hostname', 'error');
                            }
                        } catch (e) {
                            showNotification('Error processing response', 'error');
                        }
                    } else {
                        showNotification('Failed to update hostname', 'error');
                    }
                }
            };
            xhr.onerror = function() {
                hideLoading();
                showNotification(wlsT('action_error'), 'error');
            };
            
            xhr.send('customAction=updateLabel&label=' + encodeURIComponent(label) + '&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }
        
         
        
         
        function openHostnameModal() {
            var modal = document.getElementById('hostnameModal');
            var input = document.getElementById('hostname-input');
            var currentHostname = document.getElementById('server-hostname-display');
            
            if (input && currentHostname) {
                input.value = currentHostname.textContent.trim();
            }
            
            if (modal) {
                modal.classList.add('active');
                if (input) input.focus();
            }
        }
        
         
        function closeHostnameModal() {
            var modal = document.getElementById('hostnameModal');
            if (modal) {
                modal.classList.remove('active');
            }
        }
        
         
        function saveHostname() {
            var input = document.getElementById('hostname-input');
            if (!input) return;
            
            var hostname = input.value.trim();
            if (!hostname) {
                showNotification(wlsT('enter_hostname', 'Please enter a hostname'), 'error');
                return;
            }
            
             
            var hostnameRegex = /^[a-zA-Z0-9](?:[a-zA-Z0-9\-\.]{ldelim}0,251{rdelim}[a-zA-Z0-9])?$/;
            if (!hostnameRegex.test(hostname) || hostname.indexOf('..') !== -1) {
                showNotification(wlsT('hostname_help', 'Invalid hostname format.'), 'error');
                return;
            }
            
            closeHostnameModal();
            
             
            var labelInput = document.getElementById('server-label');
            if (labelInput) {
                labelInput.value = hostname;
            }
            
             
            showLoading();
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    hideLoading();
                    if (xhr.status === 200) {
                        var response = parseAjaxResponse(xhr);
                        if (response.parseError) {
                            showNotification(response.message || wlsT('action_error'), 'error');
                            return;
                        }
                        if (response.success) {
                            var display = document.getElementById('server-hostname-display');
                            var labelInput = document.getElementById('server-label');
                            if (display) display.textContent = response.label || hostname;
                            if (labelInput) labelInput.value = response.label || hostname;
                            showNotification(wlsT('hostname_updated'), 'success');
                            if (response.vm_status && lockedStates.indexOf(response.vm_status) !== -1) {
                                currentVMStatus = response.vm_status;
                                showVMLock(response.vm_status);
                                startVMStatusPolling();
                            }
                        } else {
                            showNotification(response.error || wlsT('action_error'), 'error');
                        }
                    } else {
                        showNotification(wlsT('action_error'), 'error');
                    }
                }
            };
            xhr.onerror = function() {
                hideLoading();
                showNotification(wlsT('action_error'), 'error');
            };
            
            xhr.send('customAction=updateLabel&label=' + encodeURIComponent(hostname) + '&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }
        
         
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('vps-modal-overlay')) {
                closeHostnameModal();
                closePowerConfirmModal();
                closeAddNetworkModal();
            }
        });
        
         
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeHostnameModal();
                closePowerConfirmModal();
                closeAddNetworkModal();
            }
        });
        
         
        function refreshData() {
            showLoading();
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    hideLoading();
                    if (xhr.status === 200) {
                        var response = parseAjaxResponse(xhr);
                        if (response.parseError) {
                            showNotification(response.message || wlsT('sync_failed'), 'error');
                            return;
                        }
                        if (response.success) {
                            showNotification(wlsT('refreshSuccess', 'Data synchronized successfully'), 'success');
                            setTimeout(function() { location.reload(); }, 1000);
                        } else {
                            showNotification(response.error || wlsT('sync_failed', 'Failed to sync data'), 'error');
                        }
                    } else {
                        showNotification(wlsT('sync_failed', 'Failed to sync data'), 'error');
                    }
                }
            };
            xhr.onerror = function() {
                hideLoading();
                showNotification(wlsT('action_error'), 'error');
            };
            
            xhr.send('customAction=syncVMData&token=' + encodeURIComponent(csrfToken) + '&ajax=1');
        }
        
        function showCopiedTooltip(btn) {
            if (!btn) return;
            btn.classList.add('copied');
            setTimeout(function() {
                btn.classList.remove('copied');
            }, 1500);
        }
        
        function copyToClipboard(text, btn) {
            function fallbackCopy() {
                var textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(textarea);
                showCopiedTooltip(btn);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function() {
                    showCopiedTooltip(btn);
                }).catch(fallbackCopy);
            } else {
                fallbackCopy();
            }
        }
        
        function togglePassword() {
            var hidden = document.getElementById('password-hidden');
            var visible = document.getElementById('password-visible');
            var icon = document.getElementById('password-icon');
            
            if (hidden.style.display === 'none') {
                hidden.style.display = 'inline';
                visible.style.display = 'none';
                icon.className = 'fas fa-eye';
            } else {
                hidden.style.display = 'none';
                visible.style.display = 'inline';
                icon.className = 'fas fa-eye-slash';
            }
        }
        
        function copyPassword(btn) {
            var visible = document.getElementById('password-visible');
            if (!visible) return;
            copyToClipboard(visible.textContent, btn || null);
        }
        
         
        function togglePasswordNew() {
            var hidden = document.getElementById('password-hidden-new');
            var visible = document.getElementById('password-visible-new');
            var icon = document.getElementById('password-icon-new');
            
            if (hidden.style.display === 'none') {
                hidden.style.display = 'inline';
                visible.style.display = 'none';
                icon.className = 'fas fa-eye';
            } else {
                hidden.style.display = 'none';
                visible.style.display = 'inline';
                icon.className = 'fas fa-eye-slash';
            }
        }
        
        function copyPasswordNew(btn) {
            var visible = document.getElementById('password-visible-new');
            if (!visible) return;
            copyToClipboard(visible.textContent, btn || null);
        }
        
         
        function openAddNetworkModal() {
            var modal = document.getElementById('addNetworkModal');
            if (modal) {
                modal.style.display = 'flex';
                modal.classList.add('active');
            }
        }
        
        function closeAddNetworkModal() {
            var modal = document.getElementById('addNetworkModal');
            if (modal) {
                modal.classList.remove('active');
                modal.style.display = 'none';
            }
        }
        
        function addNetworkInterface() {
            var btn = document.querySelector('#addNetworkModal .vps-btn-primary');
            var originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            btn.disabled = true;
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId + '&ajax=1', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response.success) {
                                showNotification(wlsT('iface_added', 'Network interface added! Syncing data...'), 'success');
                                closeAddNetworkModal();
                                btn.innerHTML = '<i class="fas fa-sync fa-spin"></i> Syncing...';
                                
                                setTimeout(function() {
                                    var syncXhr = new XMLHttpRequest();
                                    syncXhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId + '&ajax=1', true);
                                    syncXhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                                    syncXhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                                    syncXhr.setRequestHeader('X-CSRF-Token', csrfToken);
                                    syncXhr.onreadystatechange = function() {
                                        if (syncXhr.readyState === 4) {
                                            location.reload();
                                        }
                                    };
                                    syncXhr.onerror = function() { location.reload(); };
                                    syncXhr.send('customAction=syncVMData&token=' + encodeURIComponent(csrfToken));
                                }, 3000);
                            } else {
                                btn.innerHTML = originalText;
                                btn.disabled = false;
                                showNotification(response.error || 'Failed to add interface', 'error');
                            }
                        } catch (e) {
                            btn.innerHTML = originalText;
                            btn.disabled = false;
                            showNotification('Invalid response', 'error');
                        }
                    } else {
                        btn.innerHTML = originalText;
                        btn.disabled = false;
                        showNotification('Request failed', 'error');
                    }
                }
            };
            xhr.onerror = function() {
                btn.innerHTML = originalText;
                btn.disabled = false;
                showNotification(wlsT('action_error'), 'error');
            };
            
            xhr.send('customAction=addNetworkInterface&token=' + encodeURIComponent(csrfToken));
        }
        
        function deleteNetworkInterface(ifaceName) {
            var confirmMsg = wlsT('iface_delete_confirm', 'Are you sure you want to delete this network interface?') + ' (' + ifaceName + ')';
            
            if (!confirm(confirmMsg)) {
                return;
            }
            
            showNotification(wlsT('iface_deleting', 'Deleting interface...'), 'info');
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId + '&ajax=1', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', csrfToken);
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response.success) {
                                showNotification(wlsT('iface_deleted', 'Interface deleted! Syncing data...'), 'success');
                                
                                setTimeout(function() {
                                    var syncXhr = new XMLHttpRequest();
                                    syncXhr.open('POST', wlsClientAreaUrl + '?action=productdetails&id=' + serviceId + '&ajax=1', true);
                                    syncXhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                                    syncXhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                                    syncXhr.setRequestHeader('X-CSRF-Token', csrfToken);
                                    syncXhr.onreadystatechange = function() {
                                        if (syncXhr.readyState === 4) {
                                            location.reload();
                                        }
                                    };
                                    syncXhr.onerror = function() { location.reload(); };
                                    syncXhr.send('customAction=syncVMData&token=' + encodeURIComponent(csrfToken));
                                }, 2000);
                            } else {
                                showNotification(response.error || 'Failed to delete interface', 'error');
                            }
                        } catch (e) {
                            showNotification('Invalid response', 'error');
                        }
                    } else {
                        showNotification('Request failed', 'error');
                    }
                }
            };
            xhr.onerror = function() {
                showNotification(wlsT('action_error'), 'error');
            };
            
            xhr.send('customAction=deleteNetworkInterface&interfaceName=' + encodeURIComponent(ifaceName) + '&token=' + encodeURIComponent(csrfToken));
        }
    </script>
    
     
    <div id="addNetworkModal" class="vps-modal-overlay" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.6);z-index:9999;justify-content:center;align-items:center;">
        <div style="background:white;border-radius:16px;padding:30px;max-width:450px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,0.3);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="margin:0;font-size:1.3rem;color:#1e293b;">
                    <i class="fas fa-network-wired" style="color:#6366f1;margin-right:10px;"></i>
                    <span data-lang="add_network_interface">{$wlsLang.add_network_interface|default:'Add Network Interface'|escape:'html'}</span>
                </h3>
                <button onclick="closeAddNetworkModal()" style="background:none;border:none;font-size:1.5rem;cursor:pointer;color:#64748b;">&times;</button>
            </div>
            
            <p style="color:#64748b;margin-bottom:25px;" data-lang="add_interface_desc">{$wlsLang.add_interface_desc|default:'
                This will add a new network interface to your VPS. The new interface will be configured automatically.
            '|escape:'html'}</p>
            
            <div style="display:flex;gap:12px;justify-content:flex-end;">
                <button onclick="closeAddNetworkModal()" class="vps-btn" style="background:#e2e8f0;color:#475569;padding:10px 20px;border:none;border-radius:8px;cursor:pointer;">
                    <span data-lang="cancel">{$wlsLang.cancel|default:'Cancel'|escape:'html'}</span>
                </button>
                <button onclick="addNetworkInterface()" class="vps-btn vps-btn-primary" style="padding:10px 20px;border:none;border-radius:8px;cursor:pointer;">
                    <i class="fas fa-plus"></i>
                    <span data-lang="add_interface">{$wlsLang.add_interface|default:'Add Interface'|escape:'html'}</span>
                </button>
            </div>
        </div>
    </div>
</div>
