<?php

namespace App\Application\Teachings\Services;

/** Local API-owned Catholic teaching notes for John 5. */
class John5CatholicTeachingCatalog
{
    public static function records(string $language, string $version): array
    {
        $b = static fn (string $ref): array => ['source_name' => 'Bible', 'reference' => $ref, 'source_type' => 'bible'];
        $ccc = static fn (string $ref, string $url): array => ['source_name' => 'Catechism of the Catholic Church', 'reference' => $ref, 'source_type' => 'catechism', 'source_url' => $url];
        $n = static function (int $verse, string $text, array $sources) use ($language, $version): array { return ['book' => 'john', 'chapter' => 5, 'verse' => $verse, 'language' => $language, 'version' => $version, 'summary' => $text, 'details' => null, 'tradition' => 'Catholic', 'references' => $sources, 'sources' => $sources]; };
        $sabbath = 'https://www.vatican.va/content/catechism/en/part_three/section_two/chapter_one/article_3/i_the_sabbath_day.index.html';
        $resurrection = 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_two/article_5/ii_the_third_day_he_rose_from_the_dead.html';

        return [
            $n(0, 'Jesus heals a man on the Sabbath and then teaches about his relationship with the Father. Catholic interpretation holds together Jesus’ compassion for the suffering person and the chapter’s central claim about the Son’s authority to give life.', [$b('John 5:1-30'), $ccc('CCC 2173', $sabbath), $ccc('CCC 444', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_two/article_2/ii_christ.html')]),
            $n(0, 'The Bethesda pool scene is historically grounded in a Jerusalem water complex, while the healing itself is presented by the Gospel as a sign of Jesus’ life-giving work. Archaeology can illuminate the setting; it cannot adjudicate the miracle.', [$b('John 5:1-9'), $ccc('CCC 1503-1505', 'https://www.vatican.va/content/catechism/en/part_two/section_two/chapter_two/article_5/ii_the_anointing_of_the_sick.html')]),
            $n(9, 'Jesus’ healing on the Sabbath leads to a dispute about what honoring the day requires. The Catechism teaches that Jesus gives the Sabbath its authentic interpretation: it is a day for doing good and saving life.', [$b('John 5:8-18'), $ccc('CCC 2173', $sabbath)]),
            $n(17, 'Jesus says that the Father is working and that he also works. The Church reads this discourse within its confession that the Son is not a rival god but is eternally with the Father and shares the one divine nature.', [$b('John 5:17-23'), $ccc('CCC 242, 262', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_one/article_2/i_the_father.html')]),
            $n(24, 'The promise of eternal life belongs to the present: the believer has passed from death to life. Catholic teaching sees this life as communion with God that begins now and reaches fulfillment in the resurrection.', [$b('John 5:24-29'), $ccc('CCC 1020', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_12/i_the_last_judgment.html')]),
            $n(28, 'Jesus speaks of a future resurrection in which the dead hear his voice. The Church confesses the resurrection of the body and grounds Christian hope in Christ’s own Resurrection.', [$b('John 5:25-29'), $ccc('CCC 988-1004', $resurrection)]),
            $n(31, 'Jesus presents witnesses to his mission rather than asking listeners to accept an unsupported claim. Catholic faith is not opposed to reason; the Gospel itself appeals to testimony, works, the Father, and Scripture.', [$b('John 5:31-40'), $ccc('CCC 156', 'https://www.vatican.va/content/catechism/en/part_one/section_one/chapter_three/article_1/i_believe.html')]),
            $n(39, 'The Scriptures testify to Christ, and John calls readers to receive them in that light. Catholic interpretation reads the Old and New Testaments together while respecting the original covenant and historical setting of Israel’s Scriptures.', [$b('John 5:39-47'), $ccc('CCC 121-123', 'https://www.vatican.va/content/catechism/en/part_one/section_one/chapter_two/article_3/sacred_scripture.html')]),
        ];
    }
}
