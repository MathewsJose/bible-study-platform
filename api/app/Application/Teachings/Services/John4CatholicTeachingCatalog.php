<?php

namespace App\Application\Teachings\Services;

/** Local API-owned Catholic teaching notes for John 4. */
class John4CatholicTeachingCatalog
{
    public static function records(string $language, string $version): array
    {
        $b = static fn (string $ref): array => ['source_name' => 'Bible', 'reference' => $ref, 'source_type' => 'bible'];
        $ccc = static fn (string $ref, string $url = 'https://www.vatican.va/content/catechism/en/part_two/section_two/chapter_one/article_1.html'): array => ['source_name' => 'Catechism of the Catholic Church', 'reference' => $ref, 'source_type' => 'catechism', 'source_url' => $url];
        $n = static function (int $verse, string $text, array $sources) use ($language, $version): array { return ['book' => 'john', 'chapter' => 4, 'verse' => $verse, 'language' => $language, 'version' => $version, 'summary' => $text, 'details' => null, 'tradition' => 'Catholic', 'references' => $sources, 'sources' => $sources]; };
        $prayer = 'https://www.vatican.va/content/catechism/en/part_four/section_one/chapter_one/article_1/ii_the_revelation_of_prayer.html';
        $water = 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_8/ii_the_name%2C_titles%2C_and_symbols_of_the_holy_spirit.html';

        return [
            $n(0, 'Jesus’ conversation with the Samaritan woman crosses a real religious and social boundary. Catholic teaching sees the Gospel as addressed to every people and recognizes the woman as a witness who helps bring her town to Christ.', [$b('John 4:4-42'), $ccc('CCC 849, 852', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_9/paragraph_3_the_church_is_one%2C_holy%2C_catholic%2C_and_apostolic.html')]),
            $n(0, 'The image of living water expresses the gift of God and the life of the Spirit. Catholic teaching also uses water as a sign of the Spirit’s action in Baptism and new birth.', [$b('John 4:10-14'), $ccc('CCC 694', $water)]),
            $n(0, 'Jesus’ teaching about worship in spirit and truth does not erase the history of Israel or the Samaritan tradition. It points to worship made possible by God and centered on the revelation of Jesus.', [$b('John 4:20-26'), $ccc('CCC 2565', $prayer)]),
            $n(10, 'Jesus begins by asking the woman for a drink and then offers the gift of living water. Catholic reflection sees prayer as an encounter in which God first thirsts for the human person and invites a response.', [$b('John 4:7-15'), $ccc('CCC 2560-2561', $prayer)]),
            $n(14, 'The water Jesus gives becomes a spring leading to eternal life. The Catechism connects water imagery with the Holy Spirit and Baptism, while John’s conversation also uses thirst as an image of the human longing met by God.', [$b('John 4:10-14'), $ccc('CCC 694', $water), $ccc('CCC 1213')]),
            $n(20, 'The Samaritan woman raises the dispute between worship on Mount Gerizim and worship in Jerusalem. Jesus’ response calls for worship in spirit and truth; Catholic teaching understands Christian prayer as communion with the Father, through the Son, in the Holy Spirit.', [$b('John 4:20-24'), $ccc('CCC 2565', $prayer)]),
            $n(26, 'Jesus’ self-revelation to the woman is direct and personal. Pope Francis describes this encounter as a high point in which Jesus speaks with her across a social boundary and reveals the Father’s gift.', [$b('John 4:25-26'), ['source_name' => 'Pope Francis, General Audience (26 March 2025)', 'reference' => 'Jesus and the Samaritan woman', 'source_type' => 'magisterial_document', 'source_url' => 'https://press.vatican.va/content/salastampa/en/bollettino/pubblico/2025/03/26/250326a.html']]),
            $n(39, 'The woman’s testimony leads many Samaritans to meet Jesus for themselves. This is a model of evangelization: personal witness serves the encounter, while faith rests on hearing Christ.', [$b('John 4:28-42'), $ccc('CCC 849, 904', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_9/paragraph_3_the_church_is_one%2C_holy%2C_catholic%2C_and_apostolic.html')]),
            $n(42, 'The Samaritans call Jesus “Savior of the world.” Catholic teaching sees this universal scope in the Church’s mission to proclaim Christ to all peoples.', [$b('John 4:42'), $ccc('CCC 849, 851', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_9/paragraph_3_the_church_is_one%2C_holy%2C_catholic%2C_and_apostolic.html')]),
        ];
    }
}
