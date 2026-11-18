<?php

declare(strict_types=1);

namespace App\Infrastructure\Knowledge\Importing;

final class BibleScriptureReferenceExtractor
{
    /** @var array<string, string> */
    private const ABBREVIATIONS = [
        'Gen' => 'Genesis', 'Gn' => 'Genesis',
        'Ex' => 'Exodus', 'Exod' => 'Exodus',
        'Num' => 'Numbers', 'Nm' => 'Numbers',
        'Deut' => 'Deuteronomy', 'Dt' => 'Deuteronomy',
        'Josh' => 'Joshua', 'Jos' => 'Joshua',
        'Judg' => 'Judges', 'Jgs' => 'Judges',
        '1 Sam' => '1 Samuel', '2 Sam' => '2 Samuel', '1 Sm' => '1 Samuel', '2 Sm' => '2 Samuel',
        '1 Kgs' => '1 Kings', '2 Kgs' => '2 Kings', '1 Ki' => '1 Kings', '2 Ki' => '2 Kings',
        '1 Chr' => '1 Chronicles', '2 Chr' => '2 Chronicles',
        'Neh' => 'Nehemiah', 'Tob' => 'Tobit', 'Tb' => 'Tobit', 'Jdt' => 'Judith',
        'Esth' => 'Esther', '1 Macc' => '1 Maccabees', '2 Macc' => '2 Maccabees',
        'Ps' => 'Psalms', 'Pss' => 'Psalms', 'Prov' => 'Proverbs', 'Prv' => 'Proverbs',
        'Eccl' => 'Ecclesiastes', 'Qo' => 'Ecclesiastes', 'Song' => 'Song of Songs', 'Cant' => 'Song of Songs',
        'Wis' => 'Wisdom', 'Wisd' => 'Wisdom', 'Sir' => 'Sirach', 'Ecclus' => 'Sirach',
        'Isa' => 'Isaiah', 'Is' => 'Isaiah', 'Jer' => 'Jeremiah', 'Jr' => 'Jeremiah',
        'Lam' => 'Lamentations', 'Bar' => 'Baruch', 'Ezek' => 'Ezekiel', 'Ez' => 'Ezekiel',
        'Dan' => 'Daniel', 'Dn' => 'Daniel', 'Hos' => 'Hosea', 'Obad' => 'Obadiah',
        'Jon' => 'Jonah', 'Mic' => 'Micah', 'Nah' => 'Nahum', 'Hab' => 'Habakkuk',
        'Zeph' => 'Zephaniah', 'Hag' => 'Haggai', 'Zech' => 'Zechariah', 'Mal' => 'Malachi',
        'Mt' => 'Matthew', 'Matt' => 'Matthew', 'Mk' => 'Mark', 'Lk' => 'Luke', 'Jn' => 'John',
        'Rom' => 'Romans', '1 Cor' => '1 Corinthians', '2 Cor' => '2 Corinthians',
        'Gal' => 'Galatians', 'Eph' => 'Ephesians', 'Phil' => 'Philippians', 'Col' => 'Colossians',
        '1 Thess' => '1 Thessalonians', '2 Thess' => '2 Thessalonians',
        '1 Thes' => '1 Thessalonians', '2 Thes' => '2 Thessalonians',
        '1 Tim' => '1 Timothy', '2 Tim' => '2 Timothy', 'Tit' => 'Titus',
        'Phlm' => 'Philemon', 'Philem' => 'Philemon', 'Heb' => 'Hebrews', 'Jas' => 'James',
        'Jam' => 'James', '1 Pet' => '1 Peter', '2 Pet' => '2 Peter', '1 Pt' => '1 Peter', '2 Pt' => '2 Peter',
        '1 Jn' => '1 John', '2 Jn' => '2 John', '3 Jn' => '3 John',
        'Rev' => 'Revelation', 'Apoc' => 'Revelation',
    ];

    /** @return list<string> */
    public static function extract(string $text): array
    {
        $aliases = self::ABBREVIATIONS;

        foreach ((new BibleCanon())->books() as $book) {
            $aliases[$book] = $book;
        }

        $names = array_keys($aliases);
        usort($names, static fn (string $left, string $right): int => mb_strlen($right) <=> mb_strlen($left));

        $number = '(?:\d{1,3}|[ivxlcdm]{1,8})';
        $pattern = '/(?<![\p{L}\d])(?<book>'.implode('|', array_map(static fn (string $name): string => preg_quote($name, '/'), $names)).')\.?\s+(?<chapter>'.$number.')\s*[:.]\s*(?<verse>'.$number.')(?<range>\s*[-\x{2013}\x{2014}]\s*'.$number.')?/iu';
        preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);

        $references = [];

        foreach ($matches as $match) {
            $book = self::canonicalBook((string) $match['book'], $aliases);
            $chapter = self::arabicNumber((string) $match['chapter']);
            $verse = self::arabicNumber((string) $match['verse']);
            $range = trim((string) ($match['range'] ?? ''));

            if ($range !== '' && preg_match('/[-\x{2013}\x{2014}]\s*(?<end>'.$number.')$/iu', $range, $rangeMatch) === 1) {
                $verse .= '-'.self::arabicNumber((string) $rangeMatch['end']);
            }

            $references[] = $book.' '.$chapter.':'.$verse;
        }

        return array_values(array_unique($references));
    }

    /** @param array<string, string> $aliases */
    private static function canonicalBook(string $name, array $aliases): string
    {
        foreach ($aliases as $alias => $book) {
            if (strcasecmp($alias, $name) === 0) {
                return $book;
            }
        }

        return $name;
    }

    private static function arabicNumber(string $number): string
    {
        if (ctype_digit($number)) {
            return (string) (int) $number;
        }

        $values = ['m' => 1000, 'd' => 500, 'c' => 100, 'l' => 50, 'x' => 10, 'v' => 5, 'i' => 1];
        $total = 0;
        $previous = 0;
        $characters = array_reverse(str_split(strtolower($number)));

        foreach ($characters as $character) {
            $value = $values[$character] ?? 0;
            $total += $value < $previous ? -$value : $value;
            $previous = max($previous, $value);
        }

        return (string) $total;
    }
}
