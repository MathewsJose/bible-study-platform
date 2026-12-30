<?php

namespace App\Application\History\Services;

/** Local API catalog for John 3. */
class John3HistoricalContextCatalog
{
    public static function records(): array
    {
        $b = static fn (string $ref): array => ['source_name' => 'Bible', 'reference' => $ref];
        $s = static fn (string $name, string $ref, string $url, array $meta = []): array => array_merge(['source_name' => $name, 'reference' => $ref, 'source_url' => $url], $meta);
        $c = static fn (int $i, string $text, array $sources): array => ['verse' => null, 'chapter_index' => $i, 'content' => $text, 'sources' => $sources];
        $v = static fn (int $n, string $text, array $sources): array => ['verse' => $n, 'chapter_index' => null, 'content' => $text, 'sources' => $sources];
        $sbl = 'https://www.sbl-site.org/wp-content/uploads/2024/12/JohnJesusHistory2.pdf';

        return [
            $c(0, 'John 3 moves from Jesus’ private conversation with Nicodemus to a discussion of new birth, faith, and judgment, then to John the Baptist’s testimony. It brings together the Gospel’s themes of light, life, witness, and belief.', [$b('John 3:1-36')]),
            $c(1, 'Nicodemus is described as a Pharisee and a ruler among the people. The Gospel does not give enough information to identify him securely with any other person named in later Jewish sources.', [$b('John 3:1-2'), $s('Working Preacher, Luther Seminary', 'Historical and literary context for John 3:1-21', 'https://www.workingpreacher.org/commentaries/narrative-lectionary/nicodemus-2/commentary-on-john-31-21-3')]),
            $c(2, 'Nicodemus comes “by night.” In the story this may be practical, while John also uses darkness and light as theological imagery. The text does not tell us his motive, so secrecy or fear should not be stated as certain.', [$b('John 3:2; 3:19-21; 19:39')]),
            $c(3, 'The Greek word anōthen can mean “again” or “from above.” This double sense helps explain why Nicodemus hears a physical possibility while Jesus speaks of a birth whose source is God.', [$b('John 3:3-8'), $s('Working Preacher, Luther Seminary', 'The wordplay in “born from above”', 'https://www.workingpreacher.org/commentaries/narrative-lectionary/nicodemus-2/commentary-on-john-31-21-3')]),
            $c(4, '“Water and Spirit” echoes prophetic hopes for cleansing and a renewed heart, especially Ezekiel 36:25-27. Catholic theology also reads John 3:5 in relation to Baptism; the historical-literary echo and the later sacramental reading can be held together.', [$b('John 3:5'), $b('Ezekiel 36:25-27')]),
            $c(5, 'The image of wind in John 3:8 draws on a word that can mean wind or spirit in Greek, as in Hebrew. It is an ancient language image about the Spirit’s freedom and unseen action, not an explanation of meteorology.', [$b('John 3:8'), $b('Ezekiel 37:9-14')]),
            $c(6, 'The raised serpent recalls Numbers 21:4-9. John frames the image as a comparison pointing toward the lifting up of the Son of Man; this is a scriptural and theological connection, not a claim that the two episodes are historically identical.', [$b('John 3:14-15'), $b('Numbers 21:4-9')]),
            $c(7, 'John 3:16-21 develops the contrast between light and darkness already present in the Gospel’s opening. The passage describes God’s purpose as salvation and presents human response through belief and coming to the light.', [$b('John 1:4-9'), $b('John 3:16-21')]),
            $c(8, 'The final section places John the Baptist at a location with abundant water and portrays him as rejoicing that Jesus’ ministry is increasing. The exact site called Aenon near Salim remains uncertain.', [$b('John 3:22-30'), $s('Society of Biblical Literature', 'John, Jesus, and History: aspects of historicity', $sbl)]),
            $v(1, 'Nicodemus is introduced as a Pharisee and a leader. John later shows him speaking cautiously in the council and helping prepare Jesus’ burial; these scenes show a developing narrative role but do not settle his private motives.', [$b('John 3:1-2; 7:50-52; 19:39')]),
            $v(3, 'The phrase can be translated “born again” or “born from above.” Jesus’ following explanation points away from a second physical birth and toward life given by God’s Spirit.', [$b('John 3:3-8')]),
            $v(5, 'Catholic teaching reads being born of water and the Spirit in connection with Baptism, the sacrament of new birth. The verse is central to that theology, though its interpretation has also been discussed in wider biblical scholarship.', [$b('John 3:5'), $s('Catechism of the Catholic Church', 'CCC 1213, 1215', 'https://www.vatican.va/content/catechism/en/part_two/section_two/chapter_one/article_1.html')]),
            $v(8, 'The wind-Spirit wordplay conveys that the Spirit’s work cannot be controlled or mapped by human observers. John uses the image to explain the mystery of birth from above.', [$b('John 3:8')]),
            $v(14, 'Jesus connects his being “lifted up” with the bronze serpent raised by Moses. John’s use of the image points forward to Jesus’ death and glorification.', [$b('John 3:14-15'), $b('Numbers 21:8-9')]),
            $v(16, 'John 3:16 belongs to a passage about God’s love for the world and the sending of the Son. Its immediate context joins belief with the gift of eternal life and the purpose of salvation.', [$b('John 3:16-21')]),
            $v(22, 'The note that Jesus’ group baptized in Judea is followed by a clarification that Jesus himself did not baptize, but his disciples did. John’s wording is important when comparing this activity with later Christian sacramental practice.', [$b('John 3:22; 4:1-2')]),
            $v(23, 'Aenon near Salim is described as a place with much water. The place-name has not been securely identified, so proposed modern locations should be treated as suggestions.', [$b('John 3:23'), $s('Society of Biblical Literature', 'John, Jesus, and History: aspects of historicity', $sbl)]),
            $v(30, 'John the Baptist’s “he must increase, I must decrease” concludes his testimony by placing his own role in service of Jesus. It is a literary climax to the witness theme in John 1-3.', [$b('John 1:6-8; 3:27-30')]),
            $v(31, 'The “from above” language continues the chapter’s contrast between earthly perspective and the testimony of the one who comes from heaven.', [$b('John 3:31-36')]),
        ];
    }
}
