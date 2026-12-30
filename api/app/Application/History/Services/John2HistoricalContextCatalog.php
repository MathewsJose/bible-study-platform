<?php

namespace App\Application\History\Services;

/** Local API catalog for fast John 2 historical context and source metadata. */
class John2HistoricalContextCatalog
{
    /** @return array<int, array{verse: ?int, chapter_index: ?int, content: string, sources: array<int, array<string, mixed>>}> */
    public static function records(): array
    {
        $bible = static fn (string $reference): array => ['source_name' => 'Bible', 'reference' => $reference];
        $source = static fn (string $name, string $reference, string $url, array $metadata = []): array => array_merge([
            'source_name' => $name,
            'reference' => $reference,
            'source_url' => $url,
        ], $metadata);
        $chapter = static fn (int $index, string $content, array $sources): array => [
            'verse' => null, 'chapter_index' => $index, 'content' => $content, 'sources' => $sources,
        ];
        $verse = static fn (int $number, string $content, array $sources): array => [
            'verse' => $number, 'chapter_index' => null, 'content' => $content, 'sources' => $sources,
        ];

        return [
            $chapter(0, 'John 2 has two scenes: the wedding at Cana (2:1-11) and Jesus clearing the Jerusalem Temple area (2:13-22). The chapter links a public sign in Galilee with a confrontation in Jerusalem.', [$bible('John 2:1-22')]),
            $chapter(1, 'The location of Cana is not certain. Khirbet Qana and Kafr Kanna are leading candidates; archaeological remains and later Christian traditions inform the discussion but do not prove which village John means.', [
                $bible('John 2:1; 4:46'),
                $source('The Biblical Annals', 'Recent archaeological discussion of New Testament Cana', 'https://repozytorium.kul.pl/server/api/core/bitstreams/f9e45e8e-8cb5-4805-81ba-2c1b754ae132/content'),
                $source('De Gruyter Brill Reference', 'Cana (Khirbet Qana): site and pilgrimage evidence', 'https://www.degruyterbrill.com/document/doi/10.1515/9783110715774-099/html'),
            ]),
            $chapter(2, 'Wedding feasts were communal celebrations, and running out of wine would have been a serious failure of hospitality. John gives no duration or detailed social account, so the scale and consequences should not be overstated.', [$bible('John 2:1-3')]),
            $chapter(3, 'John identifies the six stone jars as vessels used for Jewish purification. Stone vessels are also found archaeologically at late Second Temple Jewish sites; scholars connect their material with purity practice, while the precise use of any specific vessel remains uncertain.', [
                $bible('John 2:6'),
                $source('Israel Antiquities Authority, Atiqot 106', 'Chalkstone vessels from a late Second Temple Jewish settlement', 'https://publications.iaa.org.il/atiqot/vol106/iss1/10/', [
                    'video_title' => 'A 2,000 Year-Old Stone Vessel Production Center Near Nazareth',
                    'video_embed_url' => 'https://www.youtube-nocookie.com/embed/RD63GAVtey0',
                    'video_page_url' => 'https://www.youtube.com/watch?v=RD63GAVtey0',
                    'video_note' => 'An Israel Antiquities Authority archaeologist explains chalkstone vessel production in Roman-era Galilee. It illustrates the archaeological context, not the specific jars in John 2.',
                ]),
                $source('Israel Antiquities Authority, Atiqot 113', 'Second Temple chalk quarry and stone-vessel production complex', 'https://publications.iaa.org.il/atiqot/vol113/iss1/9/'),
            ]),
            $chapter(4, 'The jars are described as holding two or three measures each. Converting ancient measures into modern litres varies by reconstruction, so the passage supports a large quantity but not one exact modern volume.', [$bible('John 2:6')]),
            $chapter(5, 'The Cana sign is called the first of Jesus’ signs in John and is narrated as revealing his glory and prompting the disciples’ belief. This is the Gospel’s theological interpretation of the event, not an archaeological conclusion.', [$bible('John 2:11')]),
            $chapter(6, 'The Temple scene occurs near Passover, when Jerusalem received pilgrims. The Gospel mentions animal sellers and money changers in the Temple area; the narrative does not provide enough detail to reconstruct every transaction or motive.', [$bible('John 2:13-16')]),
            $chapter(7, 'John places the Temple action early in Jesus’ ministry, while the Synoptic Gospels narrate a Temple cleansing near the final week. This is a real difference in narrative placement; interpreters debate its chronology and literary purpose.', [$bible('John 2:13-22'), $bible('Mark 11:15-19'), $source('New American Bible, John 2 notes', 'Note on the different placement of the Temple cleansing', 'https://press.vatican.va/archive/ENG0839/_PXA.HTM')]),
            $chapter(8, 'Jesus’ saying about raising the Temple in three days is explained by the narrator as referring to his body. John connects the saying with the disciples’ later understanding after the Resurrection.', [$bible('John 2:19-22')]),
            $chapter(9, 'The chapter ends with people reacting to signs, while Jesus is described as discerning what is in people. This closing scene prepares the reader for the following conversation with Nicodemus.', [$bible('John 2:23-25; 3:1-2')]),
            $verse(1, 'The wedding takes place at Cana in Galilee, but the exact ancient village remains disputed. Khirbet Qana and Kafr Kanna are commonly discussed candidates; archaeological evidence does not settle the identification.', [$bible('John 2:1'), $source('The Biblical Annals', 'Recent archaeological discussion of New Testament Cana', 'https://repozytorium.kul.pl/server/api/core/bitstreams/f9e45e8e-8cb5-4805-81ba-2c1b754ae132/content')]),
            $verse(3, 'The shortage of wine creates the occasion for the sign. In the story, Mary notices the need and brings it to Jesus; the text does not tell us why the supply failed.', [$bible('John 2:3-5')]),
            $verse(4, 'Jesus’ reference to his “hour” introduces a theme that develops through the Gospel and reaches its climax in his death and glorification. John 2 itself does not identify this as a clock time.', [$bible('John 2:4; 7:30; 12:23; 17:1')]),
            $verse(5, 'Mary tells the servants to do what Jesus says. Catholic reflection often reads this as a model of trustful attention to Christ; the verse itself records her instruction without spelling out a full doctrine of Mary.', [$bible('John 2:5')]),
            $verse(6, 'Stone vessels for purification fit the material culture of late Second Temple Jewish communities. Excavated chalkstone vessels provide relevant context, although they cannot identify these particular jars or prove details of this wedding.', [$bible('John 2:6'), $source('Israel Antiquities Authority, Atiqot 106', 'Chalkstone vessels from a late Second Temple Jewish settlement', 'https://publications.iaa.org.il/atiqot/vol106/iss1/10/')]),
            $verse(7, 'The servants fill the jars with water. John emphasizes their action and the steward’s tasting, while leaving the transformation itself unexplained in physical or scientific terms.', [$bible('John 2:7-9')]),
            $verse(9, 'The steward knows the wine’s quality but not where it came from; the servants know its source. This contrast supports the story’s focus on recognition and testimony.', [$bible('John 2:9-10')]),
            $verse(11, 'John calls this the beginning of Jesus’ signs and says it revealed his glory. The Catechism links the Cana sign with the Hour of Jesus’ glorification.', [$bible('John 2:11'), $source('Catechism of the Catholic Church', 'CCC 1335', 'https://www.vatican.va/content/catechism/en/part_two/section_two/chapter_one/article_3/iii_the_eucharist_in_the_economy_of_salvation.index.html')]),
            $verse(14, 'The Temple marketplace served people arriving to offer sacrifices, but John’s account focuses on Jesus’ prophetic action and does not document the market’s full organization.', [$bible('John 2:14-16')]),
            $verse(17, 'The disciples recall the scriptural line about zeal for God’s house. John presents Scripture as a lens through which they later understand Jesus’ action.', [$bible('John 2:17'), $bible('Psalm 69:9')]),
            $verse(19, 'Jesus’ “temple” saying is initially misunderstood by his interlocutors. The narrator then identifies the temple as Jesus’ body, giving the image a specifically Christological meaning.', [$bible('John 2:19-21')]),
            $verse(22, 'The disciples understand the saying after Jesus is raised and remember both his words and Scripture. John connects memory, Resurrection, and belief in this scene.', [$bible('John 2:22')]),
        ];
    }
}
