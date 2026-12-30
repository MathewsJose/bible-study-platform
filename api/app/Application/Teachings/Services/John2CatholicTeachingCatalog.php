<?php

namespace App\Application\Teachings\Services;

/** API-owned John 2 Catholic teaching records. */
class John2CatholicTeachingCatalog
{
    /** @return array<int, array<string, mixed>> */
    public static function records(string $language, string $version): array
    {
        $bible = static fn (string $reference): array => [
            'source_name' => 'Bible', 'reference' => $reference, 'source_type' => 'bible',
        ];
        $ccc = static fn (string $reference): array => [
            'source_name' => 'Catechism of the Catholic Church',
            'reference' => $reference,
            'source_type' => 'catechism',
            'source_url' => str_contains($reference, '1335')
                ? 'https://www.vatican.va/content/catechism/en/part_two/section_two/chapter_one/article_3/iii_the_eucharist_in_the_economy_of_salvation.index.html'
                : 'https://www.vatican.va/content/catechism/en/part_two/section_two/chapter_three/article_7/i_marriage_in_gods_plan.index.html',
        ];
        $note = static function (int $verse, string $content, array $sources) use ($language, $version): array {
            return [
                'book' => 'john', 'chapter' => 2, 'verse' => $verse,
                'language' => $language, 'version' => $version,
                'summary' => $content, 'details' => null,
                'tradition' => 'Catholic', 'references' => $sources, 'sources' => $sources,
            ];
        };

        return [
            $note(0, 'At Cana, Jesus performs his first sign during a wedding feast. The Church sees his presence there as affirming the goodness of marriage and pointing to Christ’s presence in the sacrament of Matrimony.', [$bible('John 2:1-11'), $ccc('CCC 1613')]),
            $note(0, 'The water becoming wine at Cana is a sign that points toward Jesus’ glorification. Catholic teaching connects the sign with the Paschal mystery and the Eucharistic cup, while preserving the story’s concrete setting at a wedding.', [$bible('John 2:1-11'), $ccc('CCC 1335')]),
            $note(0, 'Mary’s words, “Do whatever he tells you,” introduce a pattern of discipleship: trust in Jesus expressed through attentive response. The passage presents Mary directing the servants toward her Son.', [$bible('John 2:5-8')]),
            $note(4, 'Jesus’ reference to his “hour” points forward to his death, Resurrection, and glorification. The sign at Cana begins a narrative that ultimately leads toward that hour.', [$bible('John 2:4; 12:23; 17:1')]),
            $note(6, 'The jars are associated in the Gospel with purification rites. The sign can be read as a movement from water to abundant wine; Catholic interpretation treats this as a theological sign, not as a claim that Jewish purification was worthless.', [$bible('John 2:6-10'), $ccc('CCC 1335')]),
            $note(11, 'John explicitly says the sign revealed Jesus’ glory and led his disciples to believe. Catholic teaching reads Cana among the signs that disclose Christ and prepare for the Paschal mystery.', [$bible('John 2:11'), $ccc('CCC 1335')]),
            $note(14, 'Jesus’ action in the Temple expresses zeal for his Father’s house and challenges worship being turned into commerce. The Gospel does not authorize contempt for Jewish worship; Jesus and the disciples are acting within Israel’s scriptural and Temple tradition.', [$bible('John 2:13-17'), $bible('Psalm 69:9')]),
            $note(19, 'Jesus identifies the Temple image with his body. Catholic teaching sees Christ’s death and Resurrection as the center of the new worship and the meeting place between God and humanity.', [$bible('John 2:19-22'), [
                'source_name' => 'Pope Francis, Angelus (4 March 2018)',
                'reference' => 'Jesus’ body as the new Temple',
                'source_type' => 'magisterial_document',
                'source_url' => 'https://www.vatican.va/content/francesco/en/angelus/2018/documents/papa-francesco_angelus_20180304.html',
            ]]),
        ];
    }
}
