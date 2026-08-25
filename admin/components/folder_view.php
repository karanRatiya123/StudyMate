<?php
// admin/components/folder_view.php
// Renders a grid of user folders. Use within admin pages when no user_id filter
// is set. Caller passes:
//   $folders            — array of [user_id, name, email, count]
//   $folder_page        — current admin page basename (notes.php, flashcards.php, ai_logs.php)
//   $folder_label_singular / $folder_label_plural — counts label
//   $folder_empty_text  — message when zero folders
//
// koboyo folder SVG: rounded rectangle with tabbed flap + circular emblem badge.

if (!function_exists('koboyo_folder_svg')) {
    function koboyo_folder_svg(string $size = '64', bool $has_check = false): string {
        // Koboyo-style folder: warm coffee palette via currentColor for fill bg,
        // brand accent tab on the back, optional checkmark emblem on the front.
        $emblem = '';
        if ($has_check) {
            $emblem = '<!-- emblem -->
    <circle cx="40" cy="46" r="9" fill="#1A1614"/>
    <circle cx="40" cy="46" r="9" fill="none" stroke="#C45C3E" stroke-width="1.5"/>
    <path d="M36 46 L39.2 49 L44 43.5" stroke="#EACEAA" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>';
        }
        return <<<SVG
<svg class="folder-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 72" width="{$size}" height="{$size}" aria-hidden="true">
    <defs>
        <linearGradient id="folderBody" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#EACEAA"/>
            <stop offset="100%" stop-color="#D9B894"/>
        </linearGradient>
        <linearGradient id="folderTab" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#C45C3E"/>
            <stop offset="100%" stop-color="#A84A2F"/>
        </linearGradient>
        <linearGradient id="folderBack" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#DDD5CD"/>
            <stop offset="100%" stop-color="#C9BEB3"/>
        </linearGradient>
    </defs>
    <!-- back tab -->
    <path d="M8 18 Q8 14 12 14 H30 L36 20 H8 Z" fill="url(#folderTab)"/>
    <!-- back panel -->
    <rect x="6" y="18" width="68" height="44" rx="8" fill="url(#folderBack)"/>
    <!-- front pocket -->
    <path d="M6 30 Q6 24 14 24 H66 Q74 24 74 30 V58 Q74 64 66 64 H14 Q6 64 6 58 Z" fill="url(#folderBody)" stroke="#3A322C" stroke-width="1.2"/>
    <!-- top lip highlight -->
    <path d="M10 28 H70" stroke="rgba(255,255,255,0.4)" stroke-width="1.4" stroke-linecap="round"/>
    {$emblem}
</svg>
SVG;
    }
}

$folders = $folders ?? [];
$folder_page = $folder_page ?? 'notes.php';
$folder_label_singular = $folder_label_singular ?? 'item';
$folder_label_plural = $folder_label_plural ?? $folder_label_singular . 's';
$folder_empty_text = $folder_empty_text ?? 'No folders yet.';
$folder_icon_has_check = $folder_icon_has_check ?? false;
$folder_icon_type = $folder_icon_type ?? '';
?>
<div class="folder-grid">
    <?php if (empty($folders)): ?>
        <div class="folder-empty"><?php echo htmlspecialchars($folder_empty_text); ?></div>
    <?php else: foreach ($folders as $f):
        $uid = (int) $f['user_id'];
        $uname = $f['name'] ?? ('User #' . $uid);
        $uemail = $f['email'] ?? '';
        $count = (int) ($f['count'] ?? 0);
        $href = $folder_page . '?user_id=' . $uid;
        $initials = strtoupper(substr(preg_replace('/\s+/', '', $uname), 0, 1));
        if ($initials === '') $initials = '?';
    ?>
        <a class="folder-tile" href="<?php echo htmlspecialchars($href); ?>">
            <div class="folder-tile-icon">
                <?php 
                    $valid_icons = ['1', '2', '4', '5', '6', '7', '8', '9', '10', '11', '12'];
                    $icon_index = ($uid - 1) % count($valid_icons);
                    $icon_name = $valid_icons[$icon_index];
                ?>
                <img src="assets/img/<?php echo $icon_name; ?>.png" alt="Folder" class="folder-img" style="height:72px; width:auto;">
                <?php if ($folder_icon_has_check): ?>
                    <span class="folder-check-badge">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" style="width:12px; height:12px; color: #EACEAA;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                <?php elseif ($folder_icon_type === 'quiz'): ?>
                    <span class="folder-quiz-badge">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3.2" stroke="currentColor" style="width:12px; height:12px; color: #EACEAA;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                        </svg>
                    </span>
                <?php elseif ($folder_icon_type === 'report'): ?>
                    <span class="folder-report-badge">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" style="width:12px; height:12px; color: #EACEAA;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v5.25c0 .621-.504 1.125-1.125 1.125h-2.25A1.125 1.125 0 0 1 3 18.375v-5.25ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125v-9.75ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v14.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                    </span>
                <?php endif; ?>
            </div>
            <div class="folder-tile-body">
                <div class="folder-tile-name"><?php echo htmlspecialchars($uname); ?></div>
                <div class="folder-tile-email"><?php echo htmlspecialchars($uemail); ?></div>
            </div>
            <div class="folder-tile-meta">
                <span class="folder-tile-badge"><?php echo $count; ?></span>
                <span class="folder-tile-label">
                    <?php echo $count === 1 ? htmlspecialchars($folder_label_singular) : htmlspecialchars($folder_label_plural); ?>
                </span>
            </div>
        </a>
    <?php endforeach; endif; ?>
</div>
