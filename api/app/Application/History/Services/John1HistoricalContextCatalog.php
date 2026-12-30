<?php

namespace App\Application\History\Services;

/** Local API catalog for fast John 1 historical context and source metadata. */
class John1HistoricalContextCatalog
{
    /** @return array<int, array{verse: ?int, chapter_index: ?int, content: string, sources: array<int, array<string, mixed>>}> */
    public static function records(): array
    {
        $bible = static fn (string $reference): array => [
            'source_name' => 'Bible',
            'reference' => $reference,
        ];
        $source = static fn (string $name, string $reference, string $url, array $metadata = []): array => array_merge([
            'source_name' => $name,
            'reference' => $reference,
            'source_url' => $url,
        ], $metadata);
        $chapter = static fn (int $index, string $content, array $sources): array => [
            'verse' => null,
            'chapter_index' => $index,
            'content' => $content,
            'sources' => $sources,
        ];
        $verse = static fn (int $number, string $content, array $sources): array => [
            'verse' => $number,
            'chapter_index' => null,
            'content' => $content,
            'sources' => $sources,
        ];

        return [
            $chapter(0, 'John 1 opens with the Gospel’s prologue, a poetic theological introduction that presents major Johannine themes such as life, light, witness, belief, and the Incarnation.', [$bible('John 1:1-18')]),
            $chapter(1, 'The expression “In the beginning” intentionally echoes Genesis 1:1, presenting Jesus as active in creation and framing the Gospel in cosmic rather than merely local terms.', [$bible('John 1:1'), $bible('Genesis 1:1')]),
            $chapter(2, 'Many scholars place the Fourth Gospel near the end of the first century, often associating its final form with a Johannine Christian community in Asia Minor, possibly around Ephesus.', [$source('Gospel of John · Wikipedia', 'Date, authorship, and structure', 'https://en.wikipedia.org/w/index.php?title=Gospel_of_John&oldid=1381542667')]),
            $chapter(3, 'The chapter moves from cosmic revelation to public witness, then to the first disciples, joining theology, testimony, and historical calling scenes in one narrative movement.', [$bible('John 1:19-51')]),
            $chapter(4, 'Papyrus Bodmer II (P66) preserves much of John, including its opening chapters. It is often dated around the late second or early third century, but scholars have argued that handwriting-based dating could extend later; it cannot date the Gospel’s original composition.', [
                $source('CSNTM manuscript catalog', 'Papyrus P66 (Bodmer II), John 1:1-14:26', 'https://manuscripts.csntm.org/Manuscript/Group/GA_P66_Bodmer', [
                    'image_url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Papyrus66.jpg?width=600',
                    'image_alt' => 'A leaf of Papyrus 66, an early manuscript witness to the Gospel of John',
                    'image_caption' => 'Papyrus 66 (P.Bodmer II), an early manuscript witness to John. Its exact palaeographic dating is debated.',
                    'image_credit' => 'Unknown 3rd-century scribe / Wikimedia Commons',
                    'image_source_url' => 'https://commons.wikimedia.org/wiki/File:Papyrus66.jpg',
                    'image_license_url' => 'https://creativecommons.org/publicdomain/mark/1.0/',
                    'image_license_label' => 'Public Domain Mark 1.0',
                ]),
                $source('Macquarie University research repository', 'The limits of palaeographic dating for P66', 'https://researchers.mq.edu.au/en/publications/the-limits-of-palaeographic-dating-of-literary-papyri-some-observ/'),
            ]),
            $chapter(5, 'Al-Maghtas on the eastern bank of the Jordan is traditionally identified with Bethany beyond the Jordan. Archaeology documents later pilgrimage and baptism activity there, but cannot establish the exact first-century place named in John 1:28.', [
                $bible('John 1:28'),
                $source('UNESCO World Heritage Centre', 'Bethany Beyond the Jordan (Al-Maghtas)', 'https://whc.unesco.org/en/list/1446', [
                    'image_url' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/4a/Al-Maghtas%2C_2019_%2801%29.jpg/960px-Al-Maghtas%2C_2019_%2801%29.jpg',
                    'image_alt' => 'View of Al-Maghtas on the Jordan River, photographed from Qasr al-Yahud in 2019',
                    'image_caption' => 'Al-Maghtas viewed from the opposite bank of the Jordan River.',
                    'image_credit' => 'Bahnfrend / Wikimedia Commons',
                    'image_source_url' => 'https://commons.wikimedia.org/wiki/File:Al-Maghtas,_2019_(01).jpg',
                    'image_license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
                ]),
            ]),
            $chapter(6, 'The place name in John 1:28 has a textual variant: manuscripts and early interpreters preserve both “Bethany” and “Bethabara.” Modern critical editors have noted the uncertainty, so the exact site should not be treated as settled.', [
                $bible('John 1:28'),
                $source('New Testament Studies (Cambridge University Press)', 'Textual and geographical discussion of Bethany beyond the Jordan', 'https://www.cambridge.org/core/journals/new-testament-studies/article/abs/bethany-beyond-the-jordan-the-significance-of-a-johannine-motif/45E4D4BED07FFAFA86BF4190993DBFC1'),
            ]),
            $chapter(7, 'John names Bethsaida as the hometown of Andrew, Peter, and Philip. Two archaeological sites, et-Tell and el-Araj, remain candidates; both have first-century remains and fishing equipment, so the identification is still debated.', [
                $bible('John 1:44'),
                $source('Biblical Archaeology Review', 'The Great Bethsaida Debate', 'https://www.biblicalarchaeology.org/daily/biblical-sites-places/biblical-archaeology-places/the-great-bethsaida-debate/', [
                    'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/9/9b/Et-Tell_House_of_a_fisherman.jpg',
                    'image_alt' => 'Drawing of a fisherman’s house at et-Tell, one proposed location for Bethsaida',
                    'image_caption' => 'Drawing of a fisherman’s house at et-Tell, one candidate site for Bethsaida.',
                    'image_credit' => 'Hoshvilim; cropped by Jacek555 / Wikimedia Commons',
                    'image_source_url' => 'https://commons.wikimedia.org/wiki/File:Et-Tell_House_of_a_fisherman.jpg',
                    'image_license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
                    'video_title' => 'Three Decades of Excavations at Bethsaida',
                    'video_embed_url' => 'https://www.youtube-nocookie.com/embed/5d8U6g9QN3s',
                    'video_page_url' => 'https://www.youtube.com/watch?v=5d8U6g9QN3s',
                    'video_note' => 'Professor Rami Arav reviews excavations at et-Tell, one proposed Bethsaida site. The identification remains debated.',
                ]),
            ]),
            $chapter(8, 'Archaeology at Nazareth has found early Roman-period domestic structures, storage installations, pottery, and limestone vessels consistent with a Jewish village. These finds establish the settlement’s setting, not the historicity of Nathanael’s specific remark.', [
                $bible('John 1:46'),
                $source('The Bible and Interpretation', 'The Archaeology of Nazareth in the Early First Century', 'https://bibleinterp.arizona.edu/articles/archaeology-nazareth-early-first-century'),
                $source('Israel Antiquities Authority excavation report (JSTOR)', 'Settlement history of Nazareth in the Iron Age and Early Roman Period', 'https://www.jstor.org/stable/26910307', [
                    'image_url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Excavations_Homes_with_back_rooms_Church_of_the_Annunciation_200704.JPG?width=960',
                    'image_alt' => 'Excavated stone domestic structures beneath the Church of the Annunciation in Nazareth',
                    'image_caption' => 'Excavated ancient domestic structures at Nazareth. The remains are not a proven home of Jesus.',
                    'image_credit' => 'gugganij / Wikimedia Commons',
                    'image_source_url' => 'https://commons.wikimedia.org/wiki/File:Excavations_Homes_with_back_rooms_Church_of_the_Annunciation_200704.JPG',
                    'image_license_url' => 'https://creativecommons.org/licenses/by-sa/3.0/',
                    'image_license_label' => 'CC BY-SA 3.0',
                    'video_title' => 'Ken Dark: The Archaeology of Jesus’ Nazareth',
                    'video_embed_url' => 'https://www.youtube-nocookie.com/embed/t-kcZIgwPKQ',
                    'video_page_url' => 'https://www.youtube.com/watch?v=t-kcZIgwPKQ',
                    'video_note' => 'A lecture on Roman-period Nazareth. Archaeology gives context for the village; it cannot verify Nathanael’s specific words in John 1:46.',
                ]),
            ]),
            $chapter(9, 'Stepped immersion pools have been found across Judea and Galilee, including near entrances to the Jerusalem Temple. They document the importance of ritual water purification in the period; John’s baptism should not simply be equated with every use of a mikveh.', [
                $bible('John 1:25-34'),
                $source('Brill Encyclopedia of Early Christianity', 'Rick Bonnie, “Bath/Mikveh” (archaeological survey)', 'https://doi.org/10.1163/2589-7993_EECO_SIM_00000401', [
                    'image_url' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Mikvah_-_goldberg.jpg?width=960',
                    'image_alt' => 'Stone steps descending into an ancient Jewish ritual immersion pool',
                    'image_caption' => 'A photographed ritual bath described as dating to Temple times. It illustrates the form of a mikveh, not the exact practice in John 1.',
                    'image_credit' => 'Joe Goldberg / Wikimedia Commons',
                    'image_source_url' => 'https://commons.wikimedia.org/wiki/File:Mikvah_-_goldberg.jpg',
                    'image_license_url' => 'https://creativecommons.org/licenses/by-sa/2.0/',
                    'image_license_label' => 'CC BY-SA 2.0',
                    'video_title' => 'Second Temple Period Ritual Bath Discovered in the City of David',
                    'video_embed_url' => 'https://www.youtube-nocookie.com/embed/gu4dV5T2YYY',
                    'video_page_url' => 'https://www.youtube.com/watch?v=gu4dV5T2YYY',
                    'video_note' => 'A City of David / Israel Antiquities Authority report on a mikveh in Jerusalem, not the site of John’s baptism.',
                ]),
            ]),
            $verse(1, 'The Greek term logos can evoke God’s effective word in creation, personified wisdom in Jewish tradition, and rational order in Hellenistic thought, though John gives it a distinctly Christological meaning.', [$bible('John 1:1-5'), $bible('Genesis 1:1'), $source('Scriptura (University of the Free State)', 'Annette Evans, “Jesus the Word as Creator in John 1:1-3”', 'https://www.scielo.org.za/pdf/scriptur/v115/07.pdf')]),
            $verse(14, 'The phrase “dwelt among us” recalls the tabernacle in Israel’s wilderness tradition, suggesting that God’s presence is now encountered personally in Jesus.', [$bible('John 1:14'), $bible('Exodus 25:8')]),
            $verse(19, 'Questions from priests and Levites reflect the concern of Jerusalem authorities to evaluate prophetic movements and baptismal activity along the Jordan.', [$bible('John 1:19-28')]),
            $verse(19, 'John names priests and Levites among the Jerusalem delegation, but verse 24 also connects the inquiry with Pharisees. Scholars debate how these groups related institutionally in this scene, so the passage should not be reduced to a single clearly defined council.', [$bible('John 1:19-28'), $source('New Testament Studies (Cambridge University Press)', 'Relationships between Pharisees and chief priests in John and Josephus', 'https://www.cambridge.org/core/journals/new-testament-studies/article/abs/relationships-between-pharisees-and-chief-priests-some-observations-on-the-texts-in-matthew-john-and-josephus/AA31BA4EE864C11ED9860F35BA8C08D2')]),
            $verse(28, 'Bethany across the Jordan is presented as a remembered site of John the Baptist’s ministry, locating the opening testimony in a concrete geographical setting.', [$bible('John 1:28')]),
            $verse(29, '“Lamb of God” likely gathers together sacrificial imagery familiar to Jewish hearers, including Passover associations and themes of deliverance and offered innocence.', [$bible('John 1:29'), $bible('Exodus 12:1-13'), $bible('Isaiah 53:7'), $source('Journal of the Evangelical Theological Society', 'Paul M. Hoskins, “Deliverance from Death by the True Passover Lamb”', 'https://etsjets.org/wp-content/uploads/2010/06/files_JETS-PDFs_52_52-2_JETS-52-2-285-299-Hoskins.pdf')]),
            $verse(39, 'The mention of the hour suggests eyewitness memory and also fits John’s habit of assigning theological weight to time and appointed moments.', [$bible('John 1:35-39')]),
            $verse(39, 'The “tenth hour” is often converted either to about 10 a.m. or about 4 p.m., depending on the proposed ancient timekeeping system. The text does not settle the modern clock time, so it is safer to retain the ambiguity.', [$bible('John 1:39'), $source('Biblica et Patristica Thoruniensia', 'Roman versus Jewish reckoning of hours in the Gospel of John', 'https://repozytorium.kul.pl/server/api/core/bitstreams/09407eee-3481-438e-b2c6-f9a4639f2f9e/content')]),
            $verse(41, 'Andrew explains “Messiah” as “Christ,” connecting a Hebrew or Aramaic title meaning “anointed one” with its Greek equivalent. In Israel’s scriptures, anointing could describe kings and priests; the title carried varied hopes rather than one uniform political program.', [$bible('John 1:41'), $source('NET Bible study notes', 'Meaning of “Messiah” and “Christ” in John 1:41', 'https://classic.net.bible.org/bible.php/b/d/verse.php?book=Joh&chapter=1&verse=41')]),
            $verse(46, 'Nathanael’s skepticism about Nazareth reflects the village’s obscurity rather than a formal scriptural rejection of the place.', [$bible('John 1:43-46')]),
            $verse(51, 'The image of angels ascending and descending recalls Jacob’s ladder in Genesis 28, now centered on the Son of Man as the meeting place of heaven and earth.', [$bible('John 1:51'), $bible('Genesis 28:10-17')]),
            $verse(51, 'Genesis 28 is a strong likely echo, but John 1:51 does not mention a ladder or Bethel by name. Scholarship cautions against importing every detail of Jacob’s dream into the verse; the exact scope of the allusion remains discussed.', [$bible('John 1:51'), $bible('Genesis 28:10-17'), $source('Verbum Vitae / John Paul II Catholic University of Lublin', 'Method for evaluating the Genesis 28 allusion in John 1:51', 'https://czasopisma.kul.pl/index.php/ba/article/download/18930/17062/110077')]),
        ];
    }
}
