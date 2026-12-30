<?php

namespace App\Application\History\Services;

/** Local API catalog for John 5. */
class John5HistoricalContextCatalog
{
    public static function records(): array
    {
        $b = static fn (string $ref): array => ['source_name' => 'Bible', 'reference' => $ref];
        $s = static fn (string $name, string $ref, string $url, array $meta = []): array => array_merge(['source_name' => $name, 'reference' => $ref, 'source_url' => $url], $meta);
        $c = static fn (int $i, string $text, array $sources): array => ['verse' => null, 'chapter_index' => $i, 'content' => $text, 'sources' => $sources];
        $v = static fn (int $n, string $text, array $sources): array => ['verse' => $n, 'chapter_index' => null, 'content' => $text, 'sources' => $sources];
        $bar = 'https://www.biblicalarchaeology.org/daily/biblical-sites-places/jerusalem/the-bethesda-pool-site-of-one-of-jesus-miracles/';
        $bethesda = $s('Biblical Archaeology Society', 'The Bethesda Pool: excavated two-basin pool and five porticoes', $bar, [
            'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/4/4f/Bethesda_Pool_ruins_2265_%28516907989%29.jpg',
            'image_alt' => 'Ruins at the Pool of Bethesda in Jerusalem',
            'image_caption' => 'The excavated Bethesda Pool complex. These later visible ruins are not a reconstruction of the Gospel-period scene.',
            'image_credit' => 'James Emery / Wikimedia Commons',
            'image_source_url' => 'https://commons.wikimedia.org/wiki/File:Bethesda_Pool_ruins_2265_(516907989).jpg',
            'image_license_url' => 'https://creativecommons.org/licenses/by/2.0/',
            'image_license_label' => 'CC BY 2.0',
        ]);

        return [
            $c(0, 'John 5 begins with Jesus healing a man at a Jerusalem pool and develops into a dispute about the Sabbath and Jesus’ relationship with the Father. The second half is a sustained argument supported by witnesses and Scripture.', [$b('John 5:1-47')]),
            $c(1, 'The pool is placed near the Sheep Gate and called Bethesda in many modern translations. Ancient manuscripts preserve several forms of the name, including Bethesda and Bethzatha; this textual variation does not change the story’s central scene.', [$b('John 5:2'), $bethesda]),
            $c(2, 'The “five porticoes” once seemed architecturally puzzling. Excavation identified a complex of two large basins with a central division, which provides a plausible architectural explanation for five covered sides. Archaeology supports the setting detail, not the healing itself.', [$b('John 5:2'), $bethesda]),
            $c(3, 'Archaeologists have proposed that part of the pool complex functioned as a ritual bath, with a second basin serving as a reservoir. The interpretation is based on the steps and water system and remains an archaeological reconstruction.', [$b('John 5:2-4'), $bethesda]),
            $c(4, 'John says the man had been ill for thirty-eight years. The text gives the duration but no modern diagnosis, so it is not possible to identify the condition medically from this account.', [$b('John 5:5-7')]),
            $c(5, 'The healing takes place on a Sabbath and becomes a dispute about carrying a mat. First-century Jewish legal discussion about Sabbath work was diverse; the scene should not be used to portray Judaism as uniformly opposed to compassion.', [$b('John 5:8-18'), $b('Mark 2:27-28'), $s('Catechism of the Catholic Church', 'CCC 2173: the Sabbath and doing good', 'https://www.vatican.va/content/catechism/en/part_three/section_two/chapter_one/article_3/i_the_sabbath_day.index.html')]),
            $c(6, 'Jesus’ answer in verses 17-30 shifts from the healing to his work in union with the Father, including giving life and exercising judgment. The debate is about Jesus’ authority and identity, not merely about a rule for carrying a mat.', [$b('John 5:17-30')]),
            $c(7, 'Jesus names several witnesses: John the Baptist, his works, the Father, and Scripture. The list is part of John’s courtroom-like argument for the credibility of Jesus’ mission.', [$b('John 5:31-40')]),
            $c(8, 'The chapter ends with Moses invoked as a witness. John’s argument presents Jesus as the one to whom the Scriptures point; it should be read within the shared Jewish scriptural world of Jesus and his interlocutors.', [$b('John 5:39-47')]),
            $v(1, 'The unnamed feast is not identified by John. Suggestions include several Jewish festivals, but the chapter itself does not let us determine which feast or the exact date.', [$b('John 5:1')]),
            $v(2, 'The pool’s name has manuscript variants, and translations differ. The excavated site northeast of the Temple area is commonly identified with the Bethesda pool described in the Gospel.', [$b('John 5:2'), $bethesda]),
            $v(5, '“Thirty-eight years” is the duration stated in the narrative, not a basis for a retrospective medical diagnosis. John emphasizes the man’s long dependence and Jesus’ initiative.', [$b('John 5:5-9')]),
            $v(6, 'Jesus asks whether the man wants to be made well. The story places the encounter and healing at the center; it does not explain the man’s condition as a consequence of a particular sin.', [$b('John 5:6-9; 9:1-3')]),
            $v(8, 'The command to rise, take the mat, and walk is followed immediately by the man’s action. John then turns to the Sabbath dispute that this action provokes.', [$b('John 5:8-10')]),
            $v(9, 'John explicitly notes that the healing occurred on the Sabbath. The following disagreement concerns the mat-carrying instruction and Jesus’ authority; the text does not give a transcript of the legal reasoning on each side.', [$b('John 5:9-18')]),
            $v(10, 'The objection focuses on carrying the mat on the Sabbath. The Catechism summarizes Jesus’ teaching that the Sabbath is for doing good and saving life, while respecting the Sabbath’s place in Israel’s covenantal life.', [$b('John 5:10-18'), $s('Catechism of the Catholic Church', 'CCC 2173', 'https://www.vatican.va/content/catechism/en/part_three/section_two/chapter_one/article_3/i_the_sabbath_day.index.html')]),
            $v(17, 'Jesus says that the Father is working and that he also works. In John’s narrative, this statement intensifies the dispute over his relationship with God.', [$b('John 5:17-18')]),
            $v(19, 'Jesus describes his work as inseparable from what he sees the Father doing. Catholic teaching reads this passage within the Church’s confession of the Son’s unity with the Father, while the chapter itself develops the claim through Jesus’ discourse.', [$b('John 5:19-23'), $s('Catechism of the Catholic Church', 'CCC 242, 262', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_one/article_2/i_the_father.html')]),
            $v(24, 'The passage joins hearing Jesus’ word and believing the Father with having eternal life. In John, eternal life is both a present gift and a hope beyond death.', [$b('John 5:24-29')]),
            $v(28, 'Jesus speaks of a future hour when the dead will hear his voice. The saying connects the chapter’s theme of life with Christian hope in resurrection.', [$b('John 5:25-29'), $s('Catechism of the Catholic Church', 'CCC 646: the Resurrection of Christ and the raising of the dead', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_two/article_5/ii_the_third_day_he_rose_from_the_dead.html')]),
            $v(39, 'Jesus’ hearers search the Scriptures, yet John says those Scriptures testify to him. The chapter makes a theological claim about how Israel’s Scriptures are to be understood in relation to Jesus.', [$b('John 5:39-47')]),
        ];
    }
}
