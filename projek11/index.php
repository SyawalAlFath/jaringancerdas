<?php
$projects = [
    [
        'title' => 'Manajemen Aset Multimedia',
        'description' => 'Unggah dan kelola aset gambar, audio, video, dan file multimedia dalam satu tempat.',
        'category' => 'Web app', 'filter' => 'web', 'symbol' => '◈', 'url' => 'projek1/Index.php', 'cover' => 'covers/projek1.png',
    ],
    [
        'title' => 'AI Network & Server Scanner',
        'description' => 'Alat untuk memindai domain dan melihat ringkasan kondisi server.',
        'category' => 'AI & tools', 'filter' => 'ai', 'symbol' => '⌁', 'url' => 'projek2/index.php', 'cover' => 'covers/projek2.png',
    ],
    [
        'title' => 'Quiz Seru Interaktif',
        'description' => 'Kuis dengan pertanyaan acak, pilihan jawaban, dan hasil permainan.',
        'category' => 'Game', 'filter' => 'game', 'symbol' => '✳', 'url' => 'projek3/index.php', 'cover' => 'covers/projek3.png',
    ],
    [
        'title' => 'Flashcard Suara AI',
        'description' => 'Belajar kosakata lewat flashcard dan generator text-to-speech.',
        'category' => 'AI & learning', 'filter' => 'ai', 'symbol' => '♫', 'url' => 'projek4/index.php', 'cover' => 'covers/projek4.png',
    ],
    [
        'title' => 'Pemburu Objek',
        'description' => 'Eksperimen visi komputer untuk mengenali beberapa objek secara langsung.',
        'category' => 'AI & tools', 'filter' => 'ai', 'symbol' => '◎', 'url' => 'projek5/index.php', 'cover' => 'covers/projek5.png',
    ],
    [
        'title' => 'Catur',
        'description' => 'Permainan catur digital dengan papan interaktif yang siap dimainkan.',
        'category' => 'Game', 'filter' => 'game', 'symbol' => '♞', 'url' => 'projek6/index.php', 'cover' => 'covers/projek6.png',
    ],
    [
        'title' => 'WebAmp',
        'description' => 'Pemutar musik web dengan nuansa pemutar desktop klasik.',
        'category' => 'Musik', 'filter' => 'creative', 'symbol' => '♫', 'url' => 'projek7/index.php', 'cover' => 'covers/projek7.png',
    ],
    [
        'title' => 'Snake Neon Arcade',
        'description' => 'Permainan ular klasik dengan suasana arcade neon.',
        'category' => 'Game', 'filter' => 'game', 'symbol' => 'ϟ', 'url' => 'projek8/index.php', 'cover' => 'covers/projek8.png',
    ],
    [
        'title' => 'Teka-Teki Silang',
        'description' => 'Teka-teki silang interaktif dengan petunjuk mendatar dan menurun.',
        'category' => 'Puzzle', 'filter' => 'game', 'symbol' => '✚', 'url' => 'projek9/TTS.html', 'cover' => 'covers/projek9.png',
    ],
    [
        'title' => 'Tetris Klasik',
        'description' => 'Susun balok dan kejar skor tertinggi dalam permainan Tetris klasik.',
        'category' => 'Game', 'filter' => 'game', 'symbol' => '▦', 'url' => 'projek10/tetris_klasik_web.html', 'cover' => 'covers/projek10.png',
    ],
    [
        'title' => 'Ruang Media',
        'description' => 'Galeri multimedia lokal untuk mengunggah, menampilkan, mencari, mengedit, dan menghapus foto, audio, serta video.',
        'category' => 'Web app', 'filter' => 'web', 'symbol' => '▧', 'url' => 'projek11/index.php', 'cover' => 'covers/projek11.png',
    ],
];

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function renderProjectCover($project, $index, $context = '')
{
    $cover = trim((string) ($project['cover'] ?? ''));
    $class = 'project-art theme-' . ($index % 10) . ($context ? ' ' . $context : '');
    echo '<div class="' . h($class) . '">';
    if ($cover !== '') {
        echo '<img src="' . h($cover) . '" alt="Tampilan ' . h($project['title']) . '" loading="lazy">';
    } else {
        echo '<span class="art-index">' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) . ' <i>/</i> ' . str_pad((string) count($GLOBALS['projects']), 2, '0', STR_PAD_LEFT) . '</span>';
        echo '<span class="art-orbit orbit-a"></span><span class="art-orbit orbit-b"></span>';
        echo '<span class="art-symbol" aria-hidden="true">' . h($project['symbol']) . '</span>';
        echo '<span class="art-caption">' . h(strtoupper($project['category'])) . '</span>';
    }
    echo '</div>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f1f0ee">
    <meta name="description" content="Galeri proyek digital: kumpulan website, permainan, dan eksperimen interaktif.">
    <title>Syawaliansyah Pratama Al Fath — Jaringan Cerdas Multimedia</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <a class="identity" href="#beranda" aria-label="Syawaliansyah Pratama Al Fath, beranda">
            <strong>Syawaliansyah Pratama Al Fath</strong>
            <span>Jaringan Cerdas Multimedia</span>
        </a>
        <nav class="main-nav" aria-label="Navigasi utama">
            <a class="nav-current" href="#beranda">Beranda</a>
            <a href="#proyek">Proyek</a>
        </nav>
    </header>

    <main id="beranda">
        <section class="intro page-wrap">
            <div class="intro-copy">
                <p class="eyebrow"><span class="eyebrow-line"></span> Syawaliansyah - 2390343114 - TRM</p>
                <h1>Kumpulan Tugas<br><span>Jaringan Cerdas Multimedia</span></h1>
                <p class="intro-description">Sebelas proyek kecil dari awal mulai semester hingga akhir semester.</p>
                <div class="intro-actions">
                    <a class="button" href="#proyek">Jelajahi proyek <span aria-hidden="true">↘</span></a>
                    <span class="project-total"><b>11</b> PROYEK DIGITAL</span>
                </div>
            </div>
        </section>

        <section class="showcase" id="proyek" aria-label="Galeri proyek">
            <div class="carousel-shell">
                <div class="carousel-viewport" id="project-carousel" tabindex="0" aria-label="Kartu proyek. Geser atau gunakan tombol panah untuk menjelajahi.">
                    <div class="carousel-track">
                        <?php foreach ($projects as $index => $project): ?>
                            <article class="project-card" data-index="<?= $index ?>">
                                <h2 class="project-card-title"><?= h($project['title']) ?></h2>
                                <?php renderProjectCover($project, $index, 'carousel-art'); ?>
                                <a class="project-cta" href="<?= h($project['url']) ?>" target="_blank" rel="noopener">
                                    Buka proyek <span aria-hidden="true">↗</span>
                                </a>
                                <p class="project-description"><?= h($project['description']) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="carousel-status" aria-live="polite">
                <button class="carousel-arrow carousel-prev" type="button" aria-label="Proyek sebelumnya">←</button>
                <div class="carousel-status-copy">
                    <span class="carousel-current"><b>03</b><i>/</i><?= count($projects) ?></span>
                    <span class="carousel-hint">GESER KE SAMPING</span>
                </div>
                <button class="carousel-arrow carousel-next" type="button" aria-label="Proyek berikutnya">→</button>
            </div>
        </section>
    </main>

    <script src="carousel.js" defer></script>
</body>
</html>
