<?php

namespace App\Application\History\Services;

/** Local API catalog for John 4. */
class John4HistoricalContextCatalog
{
    public static function records(): array
    {
        $b = static fn (string $ref): array => ['source_name' => 'Bible', 'reference' => $ref];
        $s = static fn (string $name, string $ref, string $url, array $meta = []): array => array_merge(['source_name' => $name, 'reference' => $ref, 'source_url' => $url], $meta);
        $c = static fn (int $i, string $text, array $sources): array => ['verse' => null, 'chapter_index' => $i, 'content' => $text, 'sources' => $sources];
        $v = static fn (int $n, string $text, array $sources): array => ['verse' => $n, 'chapter_index' => null, 'content' => $text, 'sources' => $sources];

        return [
            $c(0, 'John 4 moves from Judea through Samaria to Galilee. Its two major scenes are Jesus’ conversation with a Samaritan woman at a well and the healing of a royal official’s son.', [$b('John 4:1-54')]),
            $c(1, 'The route through Samaria was a real travel option between Judea and Galilee, though travelers could also take routes east of the Jordan. John’s route is historically plausible, not evidence that every Jewish traveler used it.', [$b('John 4:3-5'), $s('Society of Biblical Literature', 'John, Jesus, and History: aspects of historicity', 'https://www.sbl-site.org/wp-content/uploads/2024/12/JohnJesusHistory2.pdf')]),
            $c(2, 'The setting near Shechem evokes the patriarchal traditions about Jacob, Joseph, and land in Genesis. The Gospel’s geography ties the encounter to a landscape shared in Jewish and Samaritan memory.', [$b('John 4:5-6; Genesis 33:18-20; 48:21-22')]),
            $c(3, 'Jewish and Samaritan communities shared Israel’s scriptural heritage but differed over the authorized place of worship. Samaritans revered Mount Gerizim; Judean worship centered on Jerusalem. The woman’s question in John reflects that concrete dispute.', [$b('John 4:19-22'), $s('UNESCO World Heritage Centre', 'Mount Gerizim and the Samaritans', 'https://whc.unesco.org/en/tentativelists/5706'), $s('Religions (MDPI)', 'Samaritan Israelites and Jews under the Shadow of Rome', 'https://www.mdpi.com/2077-1444/14/9/1149')]),
            $c(4, 'The Samaritan sanctuary on Mount Gerizim was destroyed under the Hasmonean ruler John Hyrcanus in the late second century BCE. Its destruction predates the Gospel scene by roughly a century, but the mountain remained central to Samaritan worship and identity.', [$b('John 4:20'), $s('UNESCO World Heritage Centre', 'Mount Gerizim archaeological and religious history', 'https://whc.unesco.org/en/tentativelists/5706')]),
            $c(5, 'A long-standing local tradition identifies Jacob’s Well near modern Nablus with the well in John 4. Archaeology and historical geography help describe the region, but they cannot independently verify the conversation narrated by the Gospel.', [
                $b('John 4:5-6'),
                $s('Society of Biblical Literature', 'John, Jesus, and History: aspects of historicity', 'https://www.sbl-site.org/wp-content/uploads/2024/12/JohnJesusHistory2.pdf'),
                $s('Jerusalem Patriarchate', 'The Church of Jacob’s Well and its tradition', 'https://en.jerusalem-patriarchate.info/articles-speeches/the-church-of-jacobs-well/'),
                $s('Expedition Bible video', 'Archaeology of Jacob’s Well at Shechem', 'https://www.youtube.com/watch?v=ohN7QDUpBPI', [
                    'video_title' => 'Archaeology of Jacob’s Well at Shechem',
                    'video_embed_url' => 'https://www.youtube-nocookie.com/embed/ohN7QDUpBPI',
                    'video_page_url' => 'https://www.youtube.com/watch?v=ohN7QDUpBPI',
                    'video_note' => 'A Christian site-visit and interpretation. Its identification claims should be read alongside the more cautious historical and archaeological sources listed here.',
                ]),
            ]),
            $c(6, 'Wells were ordinary places for drawing water and meeting in ancient village life. John uses the practical request for a drink as the opening of a layered conversation about God’s gift and “living water.”', [$b('John 4:7-15'), $b('Genesis 24:10-27; 29:1-12')]),
            $c(7, 'The woman’s exchange about husbands should not be reduced to a moral judgment about her. John’s story uses the exchange to develop recognition, truth, and the woman’s growing understanding of Jesus.', [$b('John 4:16-19; 4:28-29')]),
            $c(8, 'Jesus’ answer reframes the Gerizim-Jerusalem dispute around worship “in spirit and truth.” The chapter presents this as a theological claim about worship through Jesus, while preserving the historical reality of the two communities’ disagreement.', [$b('John 4:20-26')]),
            $c(9, 'The harvest sayings use familiar agricultural imagery to describe the disciples’ mission and the Samaritan villagers’ response. They are metaphors in the narrative, not a precise calendar for the season of this encounter.', [$b('John 4:27-42')]),
            $v(4, 'John says Jesus “had to” pass through Samaria. The route is geographically possible, and the wording can also carry narrative or theological force; it need not mean there was only one road.', [$b('John 4:3-5'), $s('Society of Biblical Literature', 'John, Jesus, and History: aspects of historicity', 'https://www.sbl-site.org/wp-content/uploads/2024/12/JohnJesusHistory2.pdf')]),
            $v(6, 'The well is linked to Jacob and the ancestral stories around Shechem. The site traditionally called Jacob’s Well remains an important location, but the Gospel’s theological story cannot be demonstrated by the well alone.', [$b('John 4:5-6'), $b('Genesis 33:18-20'), $s('Jerusalem Patriarchate', 'The Church of Jacob’s Well and its tradition', 'https://en.jerusalem-patriarchate.info/articles-speeches/the-church-of-jacobs-well/')]),
            $v(9, 'The woman explicitly recognizes the social boundary between Jews and Samaritans. The passage should be read against a history of shared scripture and contested worship, not as though the two groups were unrelated peoples.', [$b('John 4:9; 4:20'), $s('Religions (MDPI)', 'Samaritan Israelites and Jews under the Shadow of Rome', 'https://www.mdpi.com/2077-1444/14/9/1149')]),
            $v(10, '“Living water” can mean flowing water in ordinary speech, while Jesus develops it as a metaphor for God’s life-giving gift. The dialogue moves from the physical well to spiritual meaning.', [$b('John 4:10-14')]),
            $v(12, 'The woman invokes Jacob as an ancestor and asks whether Jesus is greater than him. This question draws on Samaritan attachment to the patriarchs and to the land around Shechem.', [$b('John 4:12'), $b('Genesis 33:18-20; 48:21-22')]),
            $v(20, 'Mount Gerizim and Jerusalem represent competing claims about the proper sanctuary. The Samaritan temple on Gerizim had been destroyed before Jesus’ lifetime, but Samaritan devotion to the mountain continued.', [$b('John 4:20-22'), $s('UNESCO World Heritage Centre', 'Mount Gerizim and the Samaritans', 'https://whc.unesco.org/en/tentativelists/5706')]),
            $v(23, '“Spirit and truth” is not a dismissal of embodied worship or of Jewish scripture. In John’s narrative it describes worship made possible by God’s Spirit and centered on the truth revealed in Jesus.', [$b('John 4:23-24')]),
            $v(26, 'Jesus’ direct self-disclosure to the Samaritan woman is a major moment in the Gospel. Pope Francis highlights the encounter as Jesus offering the Samaritan woman a profound revelation and speaking across a social boundary.', [$b('John 4:25-26'), $s('Pope Francis, General Audience (26 March 2025)', 'Jesus and the Samaritan woman', 'https://press.vatican.va/content/salastampa/en/bollettino/pubblico/2025/03/26/250326a.html')]),
            $v(28, 'The woman leaves her water jar and goes to the town. John uses the detail to move the scene from private conversation to public testimony; it should not be turned into a claim about her character.', [$b('John 4:28-30')]),
            $v(39, 'The Samaritans first respond to the woman’s testimony and then to their own encounter with Jesus. The narrative presents her as an effective witness rather than as a marginal figure.', [$b('John 4:39-42')]),
            $v(42, 'The title “Savior of the world” gives the Samaritan response a scope beyond one community. It anticipates the Gospel’s wider presentation of Jesus’ mission.', [$b('John 4:42')]),
            $v(46, 'The healing at Cana recalls the earlier sign there and connects Galilee with the preceding Samaritan scene. John’s use of “royal official” does not identify the man’s exact office or ethnicity.', [$b('John 2:1-11; 4:46-54')]),
            $v(50, 'The official trusts Jesus’ word before seeing the outcome. The servants’ report then confirms the healing and leads the household to belief.', [$b('John 4:50-53')]),
        ];
    }
}
