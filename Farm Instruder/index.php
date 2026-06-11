<?php
// Modern Cybersecurity Console Dashboard
require_once __DIR__ . '/config.php';

// Database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Database connection failed. Please ensure schema.sql has been imported and config.php matches your hosting details. Error: " . $conn->connect_error);
}

// --- Get total photo counts ---
$totalCount = 0;
$countRes = $conn->query("SELECT COUNT(*) AS total FROM photos");
if ($countRes) {
    $totalCount = (int)$countRes->fetch_assoc()['total'];
}

// --- Get today's counts ---
$todayCount = 0;
$todayRes = $conn->query("SELECT COUNT(*) AS total FROM photos WHERE DATE(created_at) = CURDATE()");
if ($todayRes) {
    $todayCount = (int)$todayRes->fetch_assoc()['total'];
}

// --- Get most recent photo ---
$latestPhoto = null;
$res = $conn->query("SELECT filename, created_at FROM photos ORDER BY created_at DESC LIMIT 1");
if ($res && $res->num_rows > 0) {
    $latestPhoto = $res->fetch_assoc();
}

// --- Check if Alert is active (within last 5 minutes / 300 seconds) ---
$isAlertActive = false;
$secondsSinceLatest = 99999;
if ($latestPhoto) {
    $secondsSinceLatest = time() - strtotime($latestPhoto['created_at']);
    if ($secondsSinceLatest <= 300) {
        $isAlertActive = true;
    }
}

// --- Get distinct dates for filter dropdown ---
$dates = [];
$dateResult = $conn->query("SELECT DISTINCT DATE(created_at) AS date FROM photos ORDER BY date DESC");
if ($dateResult) {
    while ($row = $dateResult->fetch_assoc()) {
        $dates[] = $row['date'];
    }
}

// --- If user selected a date, fetch photos for that date ---
$selectedDate = isset($_GET['date']) ? $_GET['date'] : null;
$photos = [];

if ($selectedDate) {
    $stmt = $conn->prepare("SELECT filename, created_at FROM photos WHERE DATE(created_at) = ? ORDER BY created_at DESC");
    if ($stmt) {
        $stmt->bind_param("s", $selectedDate);
        $stmt->execute();
        $stmt->bind_result($filename, $created_at);
        while ($stmt->fetch()) {
            $photos[] = ['filename' => $filename, 'created_at' => $created_at];
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="AI-assisted Farm Intruder Alert System and security monitoring console.">
  <title>Farm Intruder Security Console</title>
  
  <!-- Modern Font integration -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;700&display=swap" rel="stylesheet">
  
  <style>
    :root {
      --bg-gradient: radial-gradient(circle at 50% 0%, #1e1b4b 0%, #080710 100%);
      --card-bg: rgba(15, 23, 42, 0.45);
      --card-border: rgba(255, 255, 255, 0.08);
      --text-main: #f8fafc;
      --text-muted: #94a3b8;
      --accent-blue: #38bdf8;
      --accent-cyan: #22d3ee;
      --accent-green: #10b981;
      --accent-red: #ef4444;
      --accent-yellow: #f59e0b;
      --font-family: 'Outfit', -apple-system, sans-serif;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      background: var(--bg-gradient);
      color: var(--text-main);
      font-family: var(--font-family);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      overflow-x: hidden;
      padding-bottom: 40px;
    }

    /* Header styling */
    header {
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      background: rgba(15, 23, 42, 0.6);
      border-bottom: 1px solid var(--card-border);
      padding: 15px 30px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: sticky;
      top: 0;
      z-index: 100;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .brand img {
      height: 48px;
      width: auto;
      filter: drop-shadow(0 0 8px rgba(56, 189, 248, 0.4));
    }

    .brand h1 {
      font-size: 1.4rem;
      font-weight: 700;
      letter-spacing: 1px;
      background: linear-gradient(135deg, #ffffff 30%, var(--accent-blue));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    .system-status {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 0.85rem;
      font-weight: 500;
      background: rgba(16, 185, 129, 0.1);
      border: 1px solid rgba(16, 185, 129, 0.2);
      padding: 6px 14px;
      border-radius: 20px;
      color: var(--accent-green);
    }

    .system-status.alert-active {
      color: var(--accent-red);
      background: rgba(239, 68, 68, 0.1);
      border-color: rgba(239, 68, 68, 0.2);
      animation: alertPulseBackground 2s infinite ease-in-out;
    }

    .status-dot {
      width: 8px;
      height: 8px;
      background-color: var(--accent-green);
      border-radius: 50%;
      box-shadow: 0 0 8px var(--accent-green);
    }

    .system-status.alert-active .status-dot {
      background-color: var(--accent-red);
      box-shadow: 0 0 10px var(--accent-red);
      animation: dotPulse 1.2s infinite ease-in-out;
    }

    /* Warning Banner */
    .alert-banner {
      display: <?php echo $isAlertActive ? 'flex' : 'none'; ?>;
      background: linear-gradient(90deg, var(--accent-red), #991b1b);
      color: white;
      font-weight: 700;
      padding: 12px;
      text-align: center;
      justify-content: center;
      align-items: center;
      gap: 10px;
      font-size: 1rem;
      letter-spacing: 0.5px;
      box-shadow: 0 4px 20px rgba(239, 68, 68, 0.4);
      animation: slideDown 0.4s ease-out;
    }

    /* Main layout */
    main {
      max-width: 1400px;
      width: 100%;
      margin: 30px auto;
      padding: 0 20px;
      display: grid;
      grid-template-columns: 420px 1fr;
      gap: 30px;
    }

    @media (max-width: 1024px) {
      main {
        grid-template-columns: 1fr;
      }
    }

    /* Panel base style (Glassmorphism) */
    .panel {
      background: var(--card-bg);
      border: 1px solid var(--card-border);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border-radius: 20px;
      box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.35);
      padding: 24px;
      display: flex;
      flex-direction: column;
      gap: 20px;
      transition: transform 0.3s ease, border-color 0.3s ease;
    }

    .panel:hover {
      border-color: rgba(255, 255, 255, 0.15);
    }

    .panel-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--text-main);
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid rgba(255, 255, 255, 0.05);
      padding-bottom: 12px;
    }

    /* Stats Grid */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 15px;
    }

    .stat-card {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.03);
      padding: 15px;
      border-radius: 12px;
      text-align: left;
    }

    .stat-card p {
      font-size: 0.8rem;
      color: var(--text-muted);
      margin-bottom: 5px;
    }

    .stat-card h3 {
      font-size: 1.6rem;
      font-weight: 700;
      color: var(--text-main);
    }

    .stat-card .value-green { color: var(--accent-green); }
    .stat-card .value-cyan { color: var(--accent-cyan); }
    .stat-card .value-yellow { color: var(--accent-yellow); }

    /* Controls Panel */
    .control-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: rgba(255, 255, 255, 0.03);
      padding: 12px 16px;
      border-radius: 12px;
      border: 1px solid rgba(255, 255, 255, 0.05);
    }

    .control-label {
      font-size: 0.9rem;
      font-weight: 500;
    }

    /* Toggle Switch */
    .switch {
      position: relative;
      display: inline-block;
      width: 46px;
      height: 24px;
    }

    .switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }

    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #334155;
      transition: .3s;
      border-radius: 24px;
    }

    .slider:before {
      position: absolute;
      content: "";
      height: 18px;
      width: 18px;
      left: 3px;
      bottom: 3px;
      background-color: white;
      transition: .3s;
      border-radius: 50%;
    }

    input:checked + .slider {
      background-color: var(--accent-blue);
    }

    input:checked + .slider:before {
      transform: translateX(22px);
    }

    /* Latest Intruder Image Frame */
    .latest-container {
      position: relative;
      text-align: center;
      border-radius: 16px;
      overflow: hidden;
      background: rgba(0, 0, 0, 0.4);
      border: 2px solid rgba(255, 255, 255, 0.05);
      aspect-ratio: 4/3;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: box-shadow 0.5s ease;
    }

    .latest-container.alert-glow {
      border-color: var(--accent-red);
      box-shadow: 0 0 30px rgba(239, 68, 68, 0.5);
      animation: pulseBorder 1.5s infinite ease-in-out;
    }

    .latest-container img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      cursor: pointer;
      transition: transform 0.5s ease;
    }

    .latest-container img:hover {
      transform: scale(1.03);
    }

    .latest-info {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background: linear-gradient(transparent, rgba(0,0,0,0.85));
      padding: 20px 15px 12px;
      text-align: left;
      font-size: 0.9rem;
    }

    .latest-info .timestamp {
      font-size: 0.8rem;
      color: var(--text-muted);
      display: flex;
      align-items: center;
      gap: 5px;
    }

    /* Filter Form */
    .filter-panel {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.05);
      padding: 16px 24px;
      border-radius: 16px;
    }

    .filter-panel form {
      display: flex;
      align-items: center;
      gap: 15px;
      width: 100%;
    }

    .filter-panel select {
      background: #0f172a;
      color: white;
      border: 1px solid var(--card-border);
      padding: 10px 16px;
      border-radius: 8px;
      font-family: var(--font-family);
      font-size: 0.95rem;
      flex-grow: 1;
      cursor: pointer;
      outline: none;
      transition: border-color 0.2s;
    }

    .filter-panel select:focus {
      border-color: var(--accent-blue);
    }

    /* Gallery Grid */
    .gallery-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: 20px;
    }

    .gallery-card {
      background: rgba(15, 23, 42, 0.3);
      border: 1px solid var(--card-border);
      border-radius: 14px;
      overflow: hidden;
      cursor: pointer;
      transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }

    .gallery-card:hover {
      transform: translateY(-5px);
      border-color: var(--accent-blue);
      box-shadow: 0 8px 24px rgba(56, 189, 248, 0.25);
    }

    .gallery-card-img {
      aspect-ratio: 4/3;
      width: 100%;
      overflow: hidden;
      background: black;
    }

    .gallery-card-img img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.5s ease;
    }

    .gallery-card:hover .gallery-card-img img {
      transform: scale(1.08);
    }

    .gallery-card-info {
      padding: 12px;
      background: rgba(15, 23, 42, 0.7);
    }

    .gallery-card-info p {
      font-size: 0.8rem;
      color: var(--text-muted);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    /* Lightbox Modal */
    #lightbox {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100vw;
      height: 100vh;
      background: rgba(3, 7, 18, 0.92);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      justify-content: center;
      align-items: center;
      z-index: 1000;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    #lightbox.open {
      display: flex;
      opacity: 1;
    }

    .lightbox-content {
      position: relative;
      max-width: 90%;
      max-height: 85%;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 15px;
      animation: zoomIn 0.3s ease-out;
    }

    #lightbox-img {
      max-width: 100%;
      max-height: 70vh;
      border-radius: 12px;
      border: 1px solid rgba(255,255,255,0.1);
      box-shadow: 0 20px 50px rgba(0,0,0,0.8);
    }

    .lightbox-meta {
      display: flex;
      justify-content: space-between;
      width: 100%;
      color: white;
      align-items: center;
    }

    .lightbox-close {
      position: absolute;
      top: -45px;
      right: 0;
      background: none;
      border: none;
      color: white;
      font-size: 2rem;
      cursor: pointer;
      transition: color 0.2s;
    }

    .lightbox-close:hover {
      color: var(--accent-red);
    }

    .btn-download {
      background: var(--accent-blue);
      border: none;
      color: #0f172a;
      padding: 8px 16px;
      border-radius: 8px;
      font-family: var(--font-family);
      font-weight: 600;
      font-size: 0.85rem;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: background 0.2s;
    }

    .btn-download:hover {
      background: var(--accent-cyan);
    }

    /* Empty states */
    .empty-state {
      padding: 60px 20px;
      text-align: center;
      color: var(--text-muted);
      border: 2px dashed rgba(255,255,255,0.05);
      border-radius: 20px;
    }

    .empty-state h3 {
      font-weight: 500;
      margin-bottom: 8px;
      color: var(--text-main);
    }

    /* Animations */
    @keyframes dotPulse {
      0% { transform: scale(1); opacity: 1; }
      50% { transform: scale(1.3); opacity: 0.5; }
      100% { transform: scale(1); opacity: 1; }
    }

    @keyframes pulseBorder {
      0% { box-shadow: 0 0 15px rgba(239, 68, 68, 0.4); }
      50% { box-shadow: 0 0 30px rgba(239, 68, 68, 0.7); }
      100% { box-shadow: 0 0 15px rgba(239, 68, 68, 0.4); }
    }

    @keyframes alertPulseBackground {
      0% { background: rgba(239, 68, 68, 0.08); }
      50% { background: rgba(239, 68, 68, 0.18); }
      100% { background: rgba(239, 68, 68, 0.08); }
    }

    @keyframes slideDown {
      from { transform: translateY(-100%); }
      to { transform: translateY(0); }
    }

    @keyframes zoomIn {
      from { transform: scale(0.95); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
  </style>
</head>
<body>

  <!-- Dynamic Threat Warning Banner -->
  <div class="alert-banner" id="danger-banner">
    <span>🚨 <strong>ACTIVE THREAT DETECTED:</strong> An intruder has been registered by the sensor array!</span>
  </div>

  <!-- Header -->
  <header>
    <div class="brand">
      <img src="assets/logo.png" alt="System Logo" id="logo-img">
      <h1>FARM SECURITY CONSOLE</h1>
    </div>
    
    <div class="system-status <?php echo $isAlertActive ? 'alert-active' : ''; ?>" id="status-badge">
      <div class="status-dot"></div>
      <span id="status-text"><?php echo $isAlertActive ? 'ALERT: TARGET DETECTED' : 'MONITOR ARRAY ACTIVE'; ?></span>
    </div>
  </header>

  <!-- Main Body Grid -->
  <main>
    
    <!-- Sidebar: Stats, Controls, and Latest Capture -->
    <div style="display: flex; flex-direction: column; gap: 30px;">
      
      <!-- Stats Panel -->
      <div class="panel">
        <div class="panel-title">
          <span>📡 Operational Telemetry</span>
        </div>
        <div class="stats-grid">
          <div class="stat-card">
            <p>Today's Incidents</p>
            <h3 id="stat-today" class="value-cyan"><?php echo $todayCount; ?></h3>
          </div>
          <div class="stat-card">
            <p>Database Records</p>
            <h3 id="stat-total"><?php echo $totalCount; ?></h3>
          </div>
          <div class="stat-card">
            <p>Threat Matrix</p>
            <h3 id="stat-threat" class="<?php echo $todayCount > 3 ? 'value-red' : ($todayCount > 0 ? 'value-yellow' : 'value-green'); ?>">
              <?php 
                if ($todayCount > 3) echo 'HIGH';
                else if ($todayCount > 0) echo 'MEDIUM';
                else echo 'LOW';
              ?>
            </h3>
          </div>
          <div class="stat-card">
            <p>Sensor Network</p>
            <h3 id="stat-sensor" class="value-green">ONLINE</h3>
          </div>
        </div>
      </div>

      <!-- Controls Panel -->
      <div class="panel">
        <div class="panel-title">
          <span>⚙️ Alert Configurations</span>
        </div>
        
        <div class="control-row">
          <span class="control-label">Acoustic Audio Alarm</span>
          <label class="switch" for="toggle-sound">
            <input type="checkbox" id="toggle-sound" checked>
            <span class="slider"></span>
          </label>
        </div>

        <div class="control-row">
          <span class="control-label">Push Notifications</span>
          <label class="switch" for="toggle-push">
            <input type="checkbox" id="toggle-push" onchange="togglePushNotifications()">
            <span class="slider"></span>
          </label>
        </div>
      </div>

      <!-- Latest Intruder Frame -->
      <div class="panel">
        <div class="panel-title">
          <span>🚨 Live Monitoring Feed</span>
        </div>
        
        <div class="latest-container <?php echo $isAlertActive ? 'alert-glow' : ''; ?>" id="latest-frame">
          <?php if ($latestPhoto): ?>
            <img id="latest-img" src="uploads/<?php echo $latestPhoto['filename']; ?>" alt="Live Capture Feed" onclick="openLightbox(this.src, '<?php echo $latestPhoto['created_at']; ?>')">
            <div class="latest-info">
              <p style="font-weight: 500; margin-bottom: 2px;">Intruder Detection</p>
              <div class="timestamp">
                <span>🕒</span> <span id="latest-time"><?php echo $latestPhoto['created_at']; ?></span>
              </div>
            </div>
          <?php else: ?>
            <div id="latest-placeholder" style="padding: 40px; color: var(--text-muted); text-align: center;">
              <p style="font-size: 1.5rem; margin-bottom: 10px;">🛡️</p>
              <p>Security perimeter intact. No detections logged.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>

    <!-- Right Column: Historical Logs and Filters -->
    <div style="display: flex; flex-direction: column; gap: 30px;">
      
      <!-- Filter Panel -->
      <div class="panel">
        <div class="panel-title">
          <span>📅 Historic Incidents Lookup</span>
        </div>
        <div class="filter-panel">
          <form method="GET" id="filter-form">
            <label for="date-select" style="font-size: 0.9rem; font-weight: 500;">Select Date Range:</label>
            <select name="date" id="date-select" onchange="document.getElementById('filter-form').submit()">
              <option value="">-- Select a Date --</option>
              <?php foreach ($dates as $d): ?>
                <option value="<?php echo $d; ?>" <?php echo $d === $selectedDate ? 'selected' : ''; ?>>
                  <?php echo $d; ?> (<?php 
                    $cRes = $conn->query("SELECT COUNT(*) AS count FROM photos WHERE DATE(created_at) = '$d'");
                    echo $cRes ? $cRes->fetch_assoc()['count'] : 0;
                  ?> Detections)
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>
      </div>

      <!-- Historical Detections Gallery -->
      <div class="panel" style="flex-grow: 1;">
        <div class="panel-title">
          <span>📊 Detections Archive</span>
          <span style="font-size: 0.8rem; background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); padding: 4px 10px; border-radius: 12px;" id="selected-date-badge">
            <?php echo $selectedDate ? $selectedDate : 'No Date Selected'; ?>
          </span>
        </div>
        
        <?php if ($selectedDate): ?>
          <?php if (count($photos) > 0): ?>
            <div class="gallery-grid">
              <?php foreach ($photos as $row): ?>
                <div class="gallery-card" onclick="openLightbox('uploads/<?php echo $row['filename']; ?>', '<?php echo $row['created_at']; ?>')">
                  <div class="gallery-card-img">
                    <img src="uploads/<?php echo $row['filename']; ?>" alt="Archived detection">
                  </div>
                  <div class="gallery-card-info">
                    <p>🕒 <?php echo date('H:i:s', strtotime($row['created_at'])); ?></p>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="empty-state">
              <h3>Detections folder clean</h3>
              <p>No intruder telemetry found for this date.</p>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <div class="empty-state">
            <h3>No Date Filter Active</h3>
            <p>Please select a date from the Historic Incidents Lookup dropdown above to load logs.</p>
          </div>
        <?php endif; ?>

      </div>

    </div>

  </main>

  <!-- Lightbox Modal -->
  <div id="lightbox" onclick="closeLightbox()">
    <div class="lightbox-content" onclick="event.stopPropagation()">
      <button class="lightbox-close" onclick="closeLightbox()">&times;</button>
      <img id="lightbox-img" src="" alt="Enlarged security capture">
      <div class="lightbox-meta">
        <span id="lightbox-time" style="font-size: 0.95rem; font-weight: 500;"></span>
        <a id="lightbox-download" class="btn-download" href="" download>
          <span>📥</span> Save Frame
        </a>
      </div>
    </div>
  </div>

  <script>
    let lastTime = "<?php echo $latestPhoto ? $latestPhoto['created_at'] : ''; ?>";
    let isRequestingNotification = false;

    // Web Audio Synthesizer Alarm Sound (Native Oscillator, zero assets needed)
    function playAlertSound() {
      const isSoundEnabled = document.getElementById("toggle-sound").checked;
      if (!isSoundEnabled) return;

      try {
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        const ctx = new AudioContext();
        
        // 1st Tone (High Frequency Ping)
        const osc1 = ctx.createOscillator();
        const gain1 = ctx.createGain();
        osc1.type = 'sine';
        osc1.frequency.setValueAtTime(880, ctx.currentTime); // A5 note
        osc1.frequency.exponentialRampToValueAtTime(440, ctx.currentTime + 0.35);
        gain1.gain.setValueAtTime(0.3, ctx.currentTime);
        gain1.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.35);
        osc1.connect(gain1);
        gain1.connect(ctx.destination);
        osc1.start();
        osc1.stop(ctx.currentTime + 0.35);

        // 2nd Tone (Siren Warble)
        setTimeout(() => {
          const osc2 = ctx.createOscillator();
          const gain2 = ctx.createGain();
          osc2.type = 'sawtooth';
          osc2.frequency.setValueAtTime(587.33, ctx.currentTime); // D5 note
          osc2.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.3);
          gain2.gain.setValueAtTime(0.15, ctx.currentTime);
          gain2.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.35);
          osc2.connect(gain2);
          gain2.connect(ctx.destination);
          osc2.start();
          osc2.stop(ctx.currentTime + 0.35);
        }, 150);
      } catch (err) {
        console.error("Web Audio API error: ", err);
      }
    }

    // Toggle push notification permission requests
    function togglePushNotifications() {
      const toggle = document.getElementById("toggle-push");
      if (toggle.checked) {
        if ("Notification" in window) {
          Notification.requestPermission().then(permission => {
            toggle.checked = (permission === "granted");
          });
        } else {
          alert("This browser does not support desktop push notifications.");
          toggle.checked = false;
        }
      }
    }

    // Initialize notification states on load
    if ("Notification" in window) {
      document.getElementById("toggle-push").checked = (Notification.permission === "granted");
    } else {
      document.getElementById("toggle-push").disabled = true;
    }

    // Poll server every 10 seconds for real-time telemetry updates
    setInterval(() => {
      fetch("count.php")
        .then(res => {
          if (!res.ok) throw new Error("Network status invalid");
          return res.json();
        })
        .then(data => {
          // Dynamic offline/online check
          document.getElementById("stat-sensor").innerText = "ONLINE";
          document.getElementById("stat-sensor").className = "value-green";

          // If new detection is logged
          if (data.latest_time && data.latest_time !== lastTime) {
            lastTime = data.latest_time;

            // Trigger acoustic audio alert
            playAlertSound();

            // Trigger system push notifications
            if (Notification.permission === "granted" && document.getElementById("toggle-push").checked) {
              new Notification("🚨 INTRUDER SENSOR ALERT", {
                body: `Intruder detected at ${data.latest_time}`,
                icon: "assets/logo.png"
              });
            }

            // Update stats
            document.getElementById("stat-total").innerText = data.total;
            
            // Re-fetch database metrics for today
            fetch("index.php")
              .then(resp => resp.text())
              .then(html => {
                // Parse stats dynamically to prevent full page flicker
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                const todayVal = doc.getElementById("stat-today").innerText;
                const threatVal = doc.getElementById("stat-threat").innerText;
                const threatClass = doc.getElementById("stat-threat").className;

                document.getElementById("stat-today").innerText = todayVal;
                document.getElementById("stat-threat").innerText = threatVal;
                document.getElementById("stat-threat").className = threatClass;
              });

            // Update latest feed frame
            const frame = document.getElementById("latest-frame");
            const img = document.getElementById("latest-img");
            
            if (img) {
              img.src = "uploads/" + data.latest_filename + "?" + new Date().getTime();
              document.getElementById("latest-time").innerText = data.latest_time;
              
              // Enable alert warning styling
              frame.classList.add("alert-glow");
              document.getElementById("danger-banner").style.display = "flex";
              document.getElementById("status-badge").classList.add("alert-active");
              document.getElementById("status-text").innerText = "ALERT: TARGET DETECTED";
            } else {
              // If previously empty, force reload to populate card structure
              location.reload();
            }

            // Auto-refresh historical logs if the filter matches today's date
            const selectDate = document.getElementById("date-select").value;
            const todayStr = new Date().toISOString().split('T')[0];
            if (selectDate === todayStr) {
              setTimeout(() => { location.reload(); }, 1500);
            }
          }
        })
        .catch(err => {
          console.error("Polling error: ", err);
          document.getElementById("stat-sensor").innerText = "OFFLINE";
          document.getElementById("stat-sensor").className = "value-red";
        });
    }, 10000);

    // Dynamic UI styling timeouts for alarm states (removes threat glow after 5 minutes)
    setInterval(() => {
      if (lastTime) {
        const timeDiff = (new Date().getTime() - new Date(lastTime).getTime()) / 1000;
        if (timeDiff > 300) { // older than 5 mins
          document.getElementById("danger-banner").style.display = "none";
          document.getElementById("latest-frame").classList.remove("alert-glow");
          document.getElementById("status-badge").classList.remove("alert-active");
          document.getElementById("status-text").innerText = "MONITOR ARRAY ACTIVE";
        }
      }
    }, 15000);

    // Lightbox modal scripts
    function openLightbox(src, time) {
      const lightbox = document.getElementById("lightbox");
      const lightboxImg = document.getElementById("lightbox-img");
      const lightboxTime = document.getElementById("lightbox-time");
      const lightboxDownload = document.getElementById("lightbox-download");

      lightboxImg.src = src;
      lightboxTime.innerText = "Captured: " + time;
      lightboxDownload.href = src;
      lightboxDownload.download = src.split('/').pop();

      lightbox.classList.add("open");
    }

    function closeLightbox() {
      document.getElementById("lightbox").classList.remove("open");
    }

    // Keyboard handlers
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") closeLightbox();
    });
  </script>
</body>
</html>
<?php $conn->close(); ?>
