<?php

declare(strict_types=1);

namespace App\Application\Bible\Services;

use Illuminate\Support\Str;

final class ScriptureReferenceBuilder
{
    /**
     * @var array<string, string>
     */
    private const BOOKS = [
        'genesis' => 'Genesis',
        'exodus' => 'Exodus',
        'leviticus' => 'Leviticus',
        'numbers' => 'Numbers',
        'deuteronomy' => 'Deuteronomy',
        'joshua' => 'Joshua',
        'josue' => 'Joshua',
        'judges' => 'Judges',
        'ruth' => 'Ruth',
        '1 samuel' => '1 Samuel',
        'i samuel' => '1 Samuel',
        '2 samuel' => '2 Samuel',
        'ii samuel' => '2 Samuel',
        '1 kings' => '1 Kings',
        '3 kings' => '1 Kings',
        '2 kings' => '2 Kings',
        '4 kings' => '2 Kings',
        '1 chronicles' => '1 Chronicles',
        '1 paralipomenon' => '1 Chronicles',
        '2 chronicles' => '2 Chronicles',
        '2 paralipomenon' => '2 Chronicles',
        'ezra' => 'Ezra',
        '1 esdras' => 'Ezra',
        'nehemiah' => 'Nehemiah',
        '2 esdras' => 'Nehemiah',
        'tobit' => 'Tobit',
        'tobias' => 'Tobit',
        'judith' => 'Judith',
        'esther' => 'Esther',
        '1 maccabees' => '1 Maccabees',
        '1 machabees' => '1 Maccabees',
        '2 maccabees' => '2 Maccabees',
        '2 machabees' => '2 Maccabees',
        'job' => 'Job',
        'psalms' => 'Psalms',
        'psalm' => 'Psalms',
        'proverbs' => 'Proverbs',
        'ecclesiastes' => 'Ecclesiastes',
        'song of songs' => 'Song of Songs',
        'canticle of canticles' => 'Song of Songs',
        'wisdom' => 'Wisdom',
        'sirach' => 'Sirach',
        'ecclesiasticus' => 'Sirach',
        'isaiah' => 'Isaiah',
        'isaias' => 'Isaiah',
        'jeremiah' => 'Jeremiah',
        'jeremie' => 'Jeremiah',
        'lamentations' => 'Lamentations',
        'baruch' => 'Baruch',
        'ezekiel' => 'Ezekiel',
        'ezechiel' => 'Ezekiel',
        'daniel' => 'Daniel',
        'hosea' => 'Hosea',
        'osee' => 'Hosea',
        'joel' => 'Joel',
        'amos' => 'Amos',
        'obadiah' => 'Obadiah',
        'abdias' => 'Obadiah',
        'jonah' => 'Jonah',
        'jonas' => 'Jonah',
        'micah' => 'Micah',
        'micheas' => 'Micah',
        'nahum' => 'Nahum',
        'habakkuk' => 'Habakkuk',
        'habacuc' => 'Habakkuk',
        'zephaniah' => 'Zephaniah',
        'sophonias' => 'Zephaniah',
        'haggai' => 'Haggai',
        'aggeus' => 'Haggai',
        'zechariah' => 'Zechariah',
        'zacharias' => 'Zechariah',
        'malachi' => 'Malachi',
        'malachias' => 'Malachi',
        'matthew' => 'Matthew',
        'mark' => 'Mark',
        'luke' => 'Luke',
        'john' => 'John',
        'acts' => 'Acts',
        'romans' => 'Romans',
        '1 corinthians' => '1 Corinthians',
        '2 corinthians' => '2 Corinthians',
        'galatians' => 'Galatians',
        'ephesians' => 'Ephesians',
        'philippians' => 'Philippians',
        'colossians' => 'Colossians',
        '1 thessalonians' => '1 Thessalonians',
        '2 thessalonians' => '2 Thessalonians',
        '1 timothy' => '1 Timothy',
        '2 timothy' => '2 Timothy',
        'titus' => 'Titus',
        'philemon' => 'Philemon',
        'hebrews' => 'Hebrews',
        'james' => 'James',
        '1 peter' => '1 Peter',
        '2 peter' => '2 Peter',
        '1 john' => '1 John',
        '2 john' => '2 John',
        '3 john' => '3 John',
        'jude' => 'Jude',
        'revelation' => 'Revelation',
        'apocalypse' => 'Revelation',
    ];

    public function canonicalBook(string $book): string
    {
        $key = $this->bookKey($book);

        return self::BOOKS[$key] ?? Str::of($key)->headline()->toString();
    }

    public function normalizedBook(string $book): string
    {
        return Str::of($this->canonicalBook($book))->lower()->toString();
    }

    public function chapterReference(string $book, int $chapter): string
    {
        return sprintf('%s %d', $this->canonicalBook($book), $chapter);
    }

    public function verseReference(string $book, int $chapter, int $verse): string
    {
        return sprintf('%s %d:%d', $this->canonicalBook($book), $chapter, $verse);
    }

    private function bookKey(string $book): string
    {
        return Str::of($book)
            ->trim()
            ->replaceMatches('/[._-]+/', ' ')
            ->squish()
            ->lower()
            ->toString();
    }
}
