<?php
/**
 * Galerie « Nos réalisations » (accueil) — liste des photos.
 * Modifiable depuis l'admin : admin/realisations.php → data/realisations.json
 * Tant que ce fichier n'existe pas, les 15 maquettes d'origine sont affichées.
 */
if (!function_exists('gr_realisations')) {
    function gr_realisations_defaut(): array
    {
        $list = [];
        for ($i = 1; $i <= 15; $i++) {
            $list[] = ['src' => 'assets/img/maquettes/Maquette' . $i . ($i === 1 ? '.webp' : '.jpeg'), 'caption' => ''];
        }
        return $list;
    }

    function gr_realisations(): array
    {
        $file = dirname(__DIR__) . '/data/realisations.json';
        if (!is_file($file)) return gr_realisations_defaut();
        $d = json_decode((string) file_get_contents($file), true);
        if (!is_array($d)) return gr_realisations_defaut();
        return array_values(array_filter($d, function ($x) { return is_array($x) && !empty($x['src']); }));
    }
}
