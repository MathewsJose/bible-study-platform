export const SAMPLE_TRANSLATION = 'RSV-CE';

const JOHN_1_VERSES = [
  { verse: 1, text: 'The eternal Word already is, dwelling with God and sharing the divine identity from the beginning.' },
  { verse: 2, text: 'The Word exists with God before creation, not as a creature but in eternal communion.' },
  { verse: 3, text: 'Everything that comes into being is made through the Word, who stands as agent of creation.' },
  { verse: 4, text: 'In the Word is life itself, and that life becomes light for humanity.' },
  { verse: 5, text: 'The light continues to shine in darkness, and darkness does not defeat it.' },
  { verse: 6, text: 'John appears as a man sent by God to prepare people through witness.' },
  { verse: 7, text: 'His mission is to testify to the light so that others might believe.' },
  { verse: 8, text: 'John is not the light; he points beyond himself to the true one.' },
  { verse: 9, text: 'The true light comes into the world to enlighten every person.' },
  { verse: 10, text: 'Though the world is made through him, the world fails to recognize him.' },
  { verse: 11, text: 'He comes to his own people, yet many do not receive him.' },
  { verse: 12, text: 'Those who do receive him are given power to become children of God through faith.' },
  { verse: 13, text: 'This new birth comes from God, not from merely human origin or effort.' },
  { verse: 14, text: 'The Word becomes flesh and dwells among us, revealing divine glory full of grace and truth.' },
  { verse: 15, text: 'John bears witness that the one coming after him actually ranks before him.' },
  { verse: 16, text: 'From Christ’s fullness believers receive grace in abundance.' },
  { verse: 17, text: 'The law comes through Moses, while grace and truth arrive through Jesus Christ.' },
  { verse: 18, text: 'The Son, closest to the Father, makes the unseen God known.' },
  { verse: 19, text: 'Religious leaders from Jerusalem question John about his identity and mission.' },
  { verse: 20, text: 'John openly denies that he is the Messiah.' },
  { verse: 21, text: 'He also rejects being Elijah returned in person or the awaited Prophet.' },
  { verse: 22, text: 'The messengers press him for an answer to report back.' },
  { verse: 23, text: 'John identifies himself as a voice in the wilderness preparing the Lord’s way.' },
  { verse: 24, text: 'The questioners come from the Pharisees, representing Jewish religious concern about authority.' },
  { verse: 25, text: 'They challenge his right to baptize if he is not the Christ, Elijah, or the Prophet.' },
  { verse: 26, text: 'John answers that his baptism uses water, but a greater one already stands among them.' },
  { verse: 27, text: 'John declares himself unworthy even for the lowliest service to the coming one.' },
  { verse: 28, text: 'These events occur at Bethany across the Jordan, a remembered place of John’s ministry.' },
  { verse: 29, text: 'John names Jesus the Lamb of God who takes away the sin of the world.' },
  { verse: 30, text: 'He repeats that Jesus ranks before him because Jesus truly precedes him.' },
  { verse: 31, text: 'John explains that his ministry is ordered toward revealing Jesus to Israel.' },
  { verse: 32, text: 'He testifies that the Spirit descends and remains on Jesus.' },
  { verse: 33, text: 'God reveals that the one marked by the abiding Spirit is the true baptizer with the Holy Spirit.' },
  { verse: 34, text: 'John therefore declares that Jesus is the Son of God.' },
  { verse: 35, text: 'On the next day John again stands with two of his disciples.' },
  { verse: 36, text: 'Seeing Jesus, John once more points him out as the Lamb of God.' },
  { verse: 37, text: 'John’s disciples respond by leaving him and following Jesus.' },
  { verse: 38, text: 'Jesus turns and invites them into relationship by asking what they seek.' },
  { verse: 39, text: 'They stay with Jesus, beginning discipleship through abiding with him.' },
  { verse: 40, text: 'Andrew is identified as one of the first disciples who heard John and followed Jesus.' },
  { verse: 41, text: 'Andrew first brings his brother Simon and announces that they have found the Messiah.' },
  { verse: 42, text: 'Jesus renames Simon as Cephas, or Peter, signaling a new mission and identity.' },
  { verse: 43, text: 'The next day Jesus personally calls Philip to follow him.' },
  { verse: 44, text: 'Philip comes from Bethsaida, linking him with Andrew and Peter.' },
  { verse: 45, text: 'Philip tells Nathanael that Jesus fulfills the hopes associated with Moses and the prophets.' },
  { verse: 46, text: 'Nathanael questions whether anything good can come from Nazareth, and Philip invites him to see.' },
  { verse: 47, text: 'Jesus praises Nathanael as an Israelite without deceit.' },
  { verse: 48, text: 'Jesus reveals supernatural knowledge of Nathanael before their meeting.' },
  { verse: 49, text: 'Nathanael responds by confessing Jesus as Son of God and King of Israel.' },
  { verse: 50, text: 'Jesus promises that greater revelations will follow this first sign of insight.' },
  { verse: 51, text: 'He foretells heaven opened and angels ascending and descending upon the Son of Man.' },
];

const JOHN_1_HISTORY = {
  chapter: [
    'John 1 opens with the Gospel’s prologue, a poetic theological introduction that presents major Johannine themes such as life, light, witness, belief, and the Incarnation.',
    'The expression “In the beginning” intentionally echoes Genesis 1:1, presenting Jesus as active in creation and framing the Gospel in cosmic rather than merely local terms.',
    'Many scholars place the Fourth Gospel near the end of the first century, often associating its final form with a Johannine Christian community in Asia Minor, possibly around Ephesus.',
    'The chapter moves from cosmic revelation to public witness, then to the first disciples, joining theology, testimony, and historical calling scenes in one narrative movement.',
    'Papyrus Bodmer II (P66) preserves much of John, including its opening chapters. It is often dated around the late second or early third century, but scholars have argued that handwriting-based dating could extend later; it cannot date the Gospel’s original composition.',
    'Al-Maghtas on the eastern bank of the Jordan is traditionally identified with Bethany beyond the Jordan. Archaeology documents later pilgrimage and baptism activity there, but cannot establish the exact first-century place named in John 1:28.',
    'The place name in John 1:28 has a textual variant: manuscripts and early interpreters preserve both “Bethany” and “Bethabara.” Modern critical editors have noted the uncertainty, so the exact site should not be treated as settled.',
    'John names Bethsaida as the hometown of Andrew, Peter, and Philip. Two archaeological sites, et-Tell and el-Araj, remain candidates; both have first-century remains and fishing equipment, so the identification is still debated.',
    'Archaeology at Nazareth has found early Roman-period domestic structures, storage installations, pottery, and limestone vessels consistent with a Jewish village. These finds establish the settlement’s setting, not the historicity of Nathanael’s specific remark.',
    'Stepped immersion pools have been found across Judea and Galilee, including near entrances to the Jerusalem Temple. They document the importance of ritual water purification in the period; John’s baptism should not simply be equated with every use of a mikveh.',
  ],
  verses: {
    1: [
      'The Greek term logos can evoke God’s effective word in creation, personified wisdom in Jewish tradition, and rational order in Hellenistic thought, though John gives it a distinctly Christological meaning.',
    ],
    14: [
      'The phrase “dwelt among us” recalls the tabernacle in Israel’s wilderness tradition, suggesting that God’s presence is now encountered personally in Jesus.',
    ],
    19: [
      'Questions from priests and Levites reflect the concern of Jerusalem authorities to evaluate prophetic movements and baptismal activity along the Jordan.',
      'John names priests and Levites among the Jerusalem delegation, but verse 24 also connects the inquiry with Pharisees. Scholars debate how these groups related institutionally in this scene, so the passage should not be reduced to a single clearly defined council.',
    ],
    28: [
      'Bethany across the Jordan is presented as a remembered site of John the Baptist’s ministry, locating the opening testimony in a concrete geographical setting.',
    ],
    29: [
      '“Lamb of God” likely gathers together sacrificial imagery familiar to Jewish hearers, including Passover associations and themes of deliverance and offered innocence.',
    ],
    39: [
      'The mention of the hour suggests eyewitness memory and also fits John’s habit of assigning theological weight to time and appointed moments.',
      'The “tenth hour” is often converted either to about 10 a.m. or about 4 p.m., depending on the proposed ancient timekeeping system. The text does not settle the modern clock time, so it is safer to retain the ambiguity.',
    ],
    41: [
      'Andrew explains “Messiah” as “Christ,” connecting a Hebrew or Aramaic title meaning “anointed one” with its Greek equivalent. In Israel’s scriptures, anointing could describe kings and priests; the title carried varied hopes rather than one uniform political program.',
    ],
    46: [
      'Nathanael’s skepticism about Nazareth reflects the village’s obscurity rather than a formal scriptural rejection of the place.',
    ],
    51: [
      'The image of angels ascending and descending recalls Jacob’s ladder in Genesis 28, now centered on the Son of Man as the meeting place of heaven and earth.',
      'Genesis 28 is a strong likely echo, but John 1:51 does not mention a ladder or Bethel by name. Scholarship cautions against importing every detail of Jacob’s dream into the verse; the exact scope of the allusion remains discussed.',
    ],
  },
};

const JOHN_3_VERSES = [
  { verse: 1, text: 'Now there was a man among the Pharisees, named Nicodemus, a leader of the Jews.' },
  { verse: 2, text: 'He went to Jesus at night, and he said to him: "Rabbi, we know that you have arrived as a teacher from God. For no one would be able to accomplish these signs, which you accomplish, unless God were with him."' },
  { verse: 16, text: 'For God so loved the world that he gave his only-begotten Son, so that all who believe in him may not perish, but may have eternal life.' },
  { verse: 17, text: 'For God did not send his Son into the world, in order to judge the world, but in order that the world may be saved through him.' },
];

const JOHN_3_DRB_VERSES = [
  { verse: 1, text: 'And there was a man of the Pharisees, named Nicodemus, a ruler of the Jews.' },
  { verse: 2, text: 'This man came to Jesus by night, and said to him: Rabbi, we know that thou art come a teacher from God.' },
  { verse: 16, text: 'For God so loved the world, as to give his only begotten Son; that whosoever believeth in him, may not perish, but may have life everlasting.' },
  { verse: 17, text: 'For God sent not his Son into the world, to judge the world, but that the world may be saved by him.' },
];

const JOHN_3_HISTORY = {
  chapter: [
    'John 3 records Jesus speaking with Nicodemus, a Pharisee and Jewish leader, about new birth and God sending the Son.',
    'The chapter moves from a nighttime dialogue into a concentrated witness about belief, salvation, judgment, and divine love.',
  ],
  verses: {
    16: [
      'John 3:16 belongs within the larger conversation about rebirth, heavenly testimony, and the Son being sent for the life of the world.',
      'The verse is often read together with John 3:17, which stresses salvation rather than condemnation as the purpose of the Son being sent.',
    ],
  },
};

const JOHN_3_TEACHINGS = {
  chapter: [
    'Catholic teaching commonly reads John 3 through the themes of baptismal rebirth, faith, grace, and the saving mission of Christ.',
    'The chapter connects divine love with the sending of the Son and the offer of eternal life.',
  ],
  verses: {
    16: [
      'John 3:16 is commonly read in Catholic teaching as a concise expression of God\'s love and the saving mission of the Son.',
      'Catholic theology connects this passage with the Incarnation, redemption, faith in Christ, and the gift of eternal life.',
    ],
  },
};

const bibleSource = (reference) => ({ source_name: 'Bible', reference });
const catechismSource = (reference) => ({
  source_name: 'Catechism of the Catholic Church',
  reference,
  source_url: 'https://www.vatican.va/archive/ENG0015/_INDEX.HTM',
});
const wikipediaJohnSource = {
  source_name: 'Gospel of John · Wikipedia',
  reference: 'Date, authorship, and structure',
  source_url: 'https://en.wikipedia.org/w/index.php?title=Gospel_of_John&oldid=1381542667',
  license_url: 'https://creativecommons.org/licenses/by-sa/4.0/',
};

const JOHN_1_HISTORY_SOURCES = {
  chapter: [
    [bibleSource('John 1:1-18')],
    [bibleSource('John 1:1'), bibleSource('Genesis 1:1')],
    [wikipediaJohnSource],
    [bibleSource('John 1:19-51'), wikipediaJohnSource],
    [
      {
        source_name: 'CSNTM manuscript catalog',
        reference: 'Papyrus P66 (Bodmer II), John 1:1-14:26',
        source_url: 'https://manuscripts.csntm.org/Manuscript/Group/GA_P66_Bodmer',
        image_url: 'https://commons.wikimedia.org/wiki/Special:FilePath/Papyrus66.jpg?width=600',
        image_alt: 'A leaf of Papyrus 66, an early manuscript witness to the Gospel of John',
        image_caption: 'Papyrus 66 (P.Bodmer II), an early manuscript witness to John. The manuscript is commonly dated to around the late second or early third century; exact palaeographic dating is debated.',
        image_credit: 'Unknown 3rd-century scribe / Wikimedia Commons',
        image_source_url: 'https://commons.wikimedia.org/wiki/File:Papyrus66.jpg',
        image_license_url: 'https://creativecommons.org/publicdomain/mark/1.0/',
        image_license_label: 'Public Domain Mark 1.0',
      },
      {
        source_name: 'Macquarie University research repository',
        reference: 'The limits of palaeographic dating for P66',
        source_url: 'https://researchers.mq.edu.au/en/publications/the-limits-of-palaeographic-dating-of-literary-papyri-some-observ/',
      },
    ],
    [
      bibleSource('John 1:28'),
      {
        source_name: 'UNESCO World Heritage Centre',
        reference: 'Bethany Beyond the Jordan (Al-Maghtas)',
        source_url: 'https://whc.unesco.org/en/list/1446',
        image_url: 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/4a/Al-Maghtas%2C_2019_%2801%29.jpg/960px-Al-Maghtas%2C_2019_%2801%29.jpg',
        image_alt: 'View of Al-Maghtas on the Jordan River, photographed from Qasr al-Yahud in 2019',
        image_caption: 'Al-Maghtas viewed from the opposite bank of the Jordan River.',
        image_credit: 'Bahnfrend / Wikimedia Commons',
        image_source_url: 'https://commons.wikimedia.org/wiki/File:Al-Maghtas,_2019_(01).jpg',
        image_license_url: 'https://creativecommons.org/licenses/by-sa/4.0/',
        video_title: 'Uncovering Bethany Beyond the Jordan',
        video_embed_url: 'https://www.youtube-nocookie.com/embed/-gOrx3d8f4I',
        video_page_url: 'https://www.youtube.com/watch?v=-gOrx3d8f4I',
        video_note: 'A documentary from the site operator presenting its traditional identification. The exact location of John 1:28 is not archaeologically established.',
      },
    ],
    [
      bibleSource('John 1:28'),
      {
        source_name: 'New Testament Studies (Cambridge University Press)',
        reference: 'Textual and geographical discussion of Bethany beyond the Jordan',
        source_url: 'https://www.cambridge.org/core/journals/new-testament-studies/article/abs/bethany-beyond-the-jordan-the-significance-of-a-johannine-motif/45E4D4BED07FFAFA86BF4190993DBFC1',
      },
    ],
    [
      bibleSource('John 1:44'),
      {
        source_name: 'Biblical Archaeology Review',
        reference: 'The Great Bethsaida Debate',
        source_url: 'https://www.biblicalarchaeology.org/daily/biblical-sites-places/biblical-archaeology-places/the-great-bethsaida-debate/',
        image_url: 'https://upload.wikimedia.org/wikipedia/commons/9/9b/Et-Tell_House_of_a_fisherman.jpg',
        image_alt: 'Drawing of a fisherman’s house at et-Tell, one proposed location for Bethsaida',
        image_caption: 'Drawing of a fisherman’s house at et-Tell, one candidate site for Bethsaida.',
        image_credit: 'Hoshvilim; cropped by Jacek555 / Wikimedia Commons',
        image_source_url: 'https://commons.wikimedia.org/wiki/File:Et-Tell_House_of_a_fisherman.jpg',
        image_license_url: 'https://creativecommons.org/licenses/by-sa/4.0/',
        video_title: 'Three Decades of Excavations at Bethsaida',
        video_embed_url: 'https://www.youtube-nocookie.com/embed/5d8U6g9QN3s',
        video_page_url: 'https://www.youtube.com/watch?v=5d8U6g9QN3s',
        video_note: 'Professor Rami Arav reviews excavations at et-Tell, one proposed Bethsaida site. The identification remains debated.',
      },
    ],
    [
      bibleSource('John 1:46'),
      {
        source_name: 'The Bible and Interpretation',
        reference: 'The Archaeology of Nazareth in the Early First Century',
        source_url: 'https://bibleinterp.arizona.edu/articles/archaeology-nazareth-early-first-century',
      },
      {
        source_name: 'Israel Antiquities Authority excavation report (JSTOR)',
        reference: 'Settlement history of Nazareth in the Iron Age and Early Roman Period',
        source_url: 'https://www.jstor.org/stable/26910307',
        image_url: 'https://commons.wikimedia.org/wiki/Special:FilePath/Excavations_Homes_with_back_rooms_Church_of_the_Annunciation_200704.JPG?width=960',
        image_alt: 'Excavated stone domestic structures beneath the Church of the Annunciation in Nazareth',
        image_caption: 'Excavated ancient domestic structures at Nazareth, illustrating the village setting. The photograph shows remains at the Annunciation site, not a proven home of Jesus.',
        image_credit: 'gugganij / Wikimedia Commons',
        image_source_url: 'https://commons.wikimedia.org/wiki/File:Excavations_Homes_with_back_rooms_Church_of_the_Annunciation_200704.JPG',
        image_license_url: 'https://creativecommons.org/licenses/by-sa/3.0/',
        image_license_label: 'CC BY-SA 3.0',
        video_title: 'Ken Dark: The Archaeology of Jesus’ Nazareth',
        video_embed_url: 'https://www.youtube-nocookie.com/embed/t-kcZIgwPKQ',
        video_page_url: 'https://www.youtube.com/watch?v=t-kcZIgwPKQ',
        video_note: 'A lecture on archaeological evidence for Roman-period Nazareth. Archaeology gives context for the village; it cannot verify Nathanael’s specific words in John 1:46.',
      },
    ],
    [
      bibleSource('John 1:25-34'),
      {
        source_name: 'Brill Encyclopedia of Early Christianity',
        reference: 'Rick Bonnie, “Bath/Mikveh” (archaeological survey)',
        source_url: 'https://doi.org/10.1163/2589-7993_EECO_SIM_00000401',
        image_url: 'https://commons.wikimedia.org/wiki/Special:FilePath/Mikvah_-_goldberg.jpg?width=960',
        image_alt: 'Stone steps descending into an ancient Jewish ritual immersion pool',
        image_caption: 'A photographed ritual bath described as dating to Temple times. It illustrates the form of a mikveh; it is not evidence about the exact location or practice described in John 1.',
        image_credit: 'Joe Goldberg / Wikimedia Commons',
        image_source_url: 'https://commons.wikimedia.org/wiki/File:Mikvah_-_goldberg.jpg',
        image_license_url: 'https://creativecommons.org/licenses/by-sa/2.0/',
        image_license_label: 'CC BY-SA 2.0',
        video_title: 'Second Temple Period Ritual Bath Discovered in the City of David',
        video_embed_url: 'https://www.youtube-nocookie.com/embed/gu4dV5T2YYY',
        video_page_url: 'https://www.youtube.com/watch?v=gu4dV5T2YYY',
        video_note: 'A City of David / Israel Antiquities Authority report on a recently excavated mikveh in Jerusalem. It is an archaeological comparison, not the site of John’s baptism.',
      },
    ],
  ],
  verses: {
    1: [[
      bibleSource('John 1:1-5'),
      bibleSource('Genesis 1:1'),
      {
        source_name: 'Scriptura (University of the Free State)',
        reference: 'Annette Evans, “Jesus the Word as Creator in John 1:1-3”',
        source_url: 'https://www.scielo.org.za/pdf/scriptur/v115/07.pdf',
      },
    ]],
    14: [[bibleSource('John 1:14'), bibleSource('Exodus 25:8')]],
    19: [
      [bibleSource('John 1:19-28')],
      [{
        source_name: 'New Testament Studies (Cambridge University Press)',
        reference: 'Relationships between Pharisees and chief priests in John and Josephus',
        source_url: 'https://www.cambridge.org/core/journals/new-testament-studies/article/abs/relationships-between-pharisees-and-chief-priests-some-observations-on-the-texts-in-matthew-john-and-josephus/AA31BA4EE864C11ED9860F35BA8C08D2',
      }],
    ],
    28: [[bibleSource('John 1:28')]],
    29: [[
      bibleSource('John 1:29'),
      bibleSource('Exodus 12:1-13'),
      bibleSource('Isaiah 53:7'),
      {
        source_name: 'Journal of the Evangelical Theological Society',
        reference: 'Paul M. Hoskins, “Deliverance from Death by the True Passover Lamb”',
        source_url: 'https://etsjets.org/wp-content/uploads/2010/06/files_JETS-PDFs_52_52-2_JETS-52-2-285-299-Hoskins.pdf',
      },
    ]],
    39: [
      [bibleSource('John 1:35-39')],
      [{
        source_name: 'Biblica et Patristica Thoruniensia',
        reference: 'Roman versus Jewish reckoning of hours in the Gospel of John',
        source_url: 'https://repozytorium.kul.pl/server/api/core/bitstreams/09407eee-3481-438e-b2c6-f9a4639f2f9e/content',
      }],
    ],
    41: [[
      bibleSource('John 1:41'),
      {
        source_name: 'NET Bible study notes',
        reference: 'Meaning of “Messiah” and “Christ” in John 1:41',
        source_url: 'https://classic.net.bible.org/bible.php/b/d/verse.php?book=Joh&chapter=1&verse=41',
      },
    ]],
    46: [[bibleSource('John 1:43-46')]],
    51: [
      [bibleSource('John 1:51'), bibleSource('Genesis 28:10-17')],
      [{
        source_name: 'Verbum Vitae / John Paul II Catholic University of Lublin',
        reference: 'Method for evaluating the Genesis 28 allusion in John 1:51',
        source_url: 'https://czasopisma.kul.pl/index.php/ba/article/download/18930/17062/110077',
      }],
    ],
  },
};

const JOHN_5_HISTORY = {
  chapter: [
    'Archaeological excavations at Bethesda exposed two adjacent pools. Their arrangement may help explain John’s unusual description of five porticoes, though interpretations of the site’s phases and use remain debated.',
  ],
};

const JOHN_5_HISTORY_SOURCES = {
  chapter: [[
    bibleSource('John 5:2-9'),
    {
      source_name: 'Revue Biblique (Peeters Publishers)',
      reference: 'The Pool(s) of Bethesda and the Healing in John 5',
      source_url: 'https://poj.peeters-leuven.be/content.php?id=3206458&journal_code=RBI&url=article',
    },
  ]],
};

const JOHN_9_HISTORY = {
  chapter: [
    'A large stepped pool from Jerusalem’s late Second Temple period was uncovered near the traditional Siloam area in 2004. It is often identified with the pool in John 9, but the precise identification is debated by archaeologists.',
  ],
};

const JOHN_9_HISTORY_SOURCES = {
  chapter: [[
    bibleSource('John 9:1-11'),
    {
      source_name: 'Biblical Archaeology Review',
      reference: 'Siloam Pool: identification and excavation history',
      source_url: 'https://www.biblicalarchaeology.org/daily/ancient-cultures/ancient-israel/rethinking-the-pool-of-siloam/',
    },
  ]],
};

const JOHN_18_HISTORY = {
  chapter: [
    'A Latin inscription found at Caesarea names Pontius Pilate and gives his title as prefect of Judaea. It independently confirms the Roman official named in the Passion narratives, but it does not verify the details of Jesus’ trial.',
  ],
};

const JOHN_18_HISTORY_SOURCES = {
  chapter: [[
    bibleSource('John 18:28-19:16'),
    {
      source_name: 'The Israel Museum, Jerusalem',
      reference: 'Latin dedicatory inscription mentioning Pontius Pilate',
      source_url: 'https://www.imj.org.il/en/node/6580989',
    },
  ]],
};

const JOHN_21_HISTORY = {
  chapter: [
    'A wooden fishing boat recovered from the Sea of Galilee in 1986 has been dated to the first century BCE or CE. It helps illustrate the kinds of boats used in the region; there is no evidence that it belonged to Jesus or his disciples.',
  ],
};

const JOHN_21_HISTORY_SOURCES = {
  chapter: [[
    bibleSource('John 21:1-11'),
    {
      source_name: 'Religious Studies Center, Brigham Young University',
      reference: 'Archaeological survey of first-century Capernaum and the Sea of Galilee boat',
      source_url: 'https://rsc.byu.edu/ministry-peter-chief-apostle/simon-peter-capernaum-archaeological-survey-first-century-village',
    },
  ]],
};

const JOHN_3_HISTORY_SOURCES = {
  chapter: [[bibleSource('John 3:1-15'), bibleSource('Numbers 21:4-9')], [bibleSource('John 3:16-36')]],
  verses: { 16: [[bibleSource('John 3:16-17')], [bibleSource('John 3:16-17')]] },
};

const JOHN_3_TEACHING_SOURCES = {
  chapter: [
    [bibleSource('John 3:1-15'), catechismSource('CCC 1215'), catechismSource('CCC 1257')],
    [bibleSource('John 3:16-17'), catechismSource('CCC 458'), catechismSource('CCC 679')],
  ],
  verses: {
    16: [
      [bibleSource('John 3:16'), catechismSource('CCC 458'), catechismSource('CCC 679')],
      [bibleSource('John 3:16-17'), catechismSource('CCC 458'), catechismSource('CCC 679')],
    ],
  },
};

function selectedNoteSources(sourceSet, verse, chapterNoteCount = 2) {
  if (verse == null) return sourceSet.chapter;
  return [...sourceSet.chapter.slice(0, chapterNoteCount), ...(sourceSet.verses[Number(verse)] ?? [])];
}

export function getSupplementalHistoricalData(book, chapter, verse) {
  if (book !== 'John' || Number(chapter) !== 1) return { items: [], itemSources: [] };

  const supplementalIndexes = verse == null
    ? [4, 5, 6, 7, 8, 9]
    : (Number(verse) === 1 || Number(verse) === 14
        ? [4]
        : (Number(verse) === 28
            ? [5, 6]
            : (Number(verse) === 44
                ? [7]
                : (Number(verse) === 46
                    ? [8]
                    : ([25, 26, 27, 29, 30, 31, 32, 33, 34].includes(Number(verse)) ? [9] : [])))));
  const supplementalVerseNoteIndex = ({ 19: 1, 39: 1, 41: 0, 51: 1 })[Number(verse)];

  return {
    items: [
      ...supplementalIndexes.map((index) => JOHN_1_HISTORY.chapter[index]),
      ...(supplementalVerseNoteIndex == null ? [] : [JOHN_1_HISTORY.verses[Number(verse)][supplementalVerseNoteIndex]]),
    ],
    itemSources: [
      ...supplementalIndexes.map((index) => JOHN_1_HISTORY_SOURCES.chapter[index]),
      ...(supplementalVerseNoteIndex == null ? [] : [JOHN_1_HISTORY_SOURCES.verses[Number(verse)][supplementalVerseNoteIndex]]),
    ],
  };
}

export function getSampleBibleContent(book, chapter, version = 'cpdv') {
  if (book === 'John' && Number(chapter) === 3) {
    if (version === 'drb') {
      return {
        translation: 'DRB',
        sampleMode: true,
        copyrightNotice:
          'This local sample mirrors the bundled public-domain Douay-Rheims seed data. Connect the backend for database-backed reader versions.',
        verses: JOHN_3_DRB_VERSES,
      };
    }

    if (version === 'nrsvce') {
      return {
        translation: SAMPLE_TRANSLATION,
        sampleMode: true,
        copyrightNotice:
          'NRSV-CE requires licensed source text. This local fallback shows study summaries only, not the NRSV-CE Bible text.',
        verses: [],
      };
    }

    return {
      translation: 'CPDV',
      sampleMode: true,
      copyrightNotice:
        'This local sample mirrors the public-domain CPDV import target. Connect the backend for the database-backed reader.',
      verses: JOHN_3_VERSES,
    };
  }

  if (book === 'John' && Number(chapter) === 1) {
    return {
      translation: SAMPLE_TRANSLATION,
      sampleMode: true,
      copyrightNotice:
        'RSV-CE is a copyrighted translation. This local sample uses concise study summaries for John 1; connect a licensed backend for full RSV-CE text.',
      verses: JOHN_1_VERSES,
    };
  }

  return {
    translation: SAMPLE_TRANSLATION,
    sampleMode: true,
    verses: [],
  };
}

export function getSampleHistoricalData(book, chapter, verse) {
  if (book === 'John' && Number(chapter) === 5) {
    return { items: JOHN_5_HISTORY.chapter, itemSources: JOHN_5_HISTORY_SOURCES.chapter };
  }

  if (book === 'John' && Number(chapter) === 9) {
    return { items: JOHN_9_HISTORY.chapter, itemSources: JOHN_9_HISTORY_SOURCES.chapter };
  }

  if (book === 'John' && Number(chapter) === 18) {
    return { items: JOHN_18_HISTORY.chapter, itemSources: JOHN_18_HISTORY_SOURCES.chapter };
  }

  if (book === 'John' && Number(chapter) === 21) {
    return { items: JOHN_21_HISTORY.chapter, itemSources: JOHN_21_HISTORY_SOURCES.chapter };
  }

  if (book === 'John' && Number(chapter) === 3) {
    return {
      items: verse == null
        ? JOHN_3_HISTORY.chapter
        : [...JOHN_3_HISTORY.chapter.slice(0, 1), ...(JOHN_3_HISTORY.verses[Number(verse)] ?? [])],
      itemSources: selectedNoteSources(JOHN_3_HISTORY_SOURCES, verse, 1),
    };
  }

  if (book === 'John' && Number(chapter) === 1) {
    const items = verse == null
      ? JOHN_1_HISTORY.chapter
      : [...JOHN_1_HISTORY.chapter.slice(0, 2), ...(JOHN_1_HISTORY.verses[Number(verse)] ?? [])];
    const itemSources = selectedNoteSources(JOHN_1_HISTORY_SOURCES, verse);
    const supplemental = verse == null ? { items: [], itemSources: [] } : getSupplementalHistoricalData(book, chapter, verse);
    const additionalSupplemental = supplemental.items.reduce((result, item, index) => {
      if (!items.includes(item)) {
        result.items.push(item);
        result.itemSources.push(supplemental.itemSources[index]);
      }
      return result;
    }, { items: [], itemSources: [] });

    return {
      items: [...items, ...additionalSupplemental.items],
      itemSources: [...itemSources, ...additionalSupplemental.itemSources],
    };
  }

  return {
    items: [],
  };
}

export function getSampleTeachingsData(book, chapter, verse) {
  if (book === 'John' && Number(chapter) === 3) {
    return {
      items: verse == null
        ? JOHN_3_TEACHINGS.chapter
        : [...JOHN_3_TEACHINGS.chapter.slice(0, 1), ...(JOHN_3_TEACHINGS.verses[Number(verse)] ?? [])],
      itemSources: selectedNoteSources(JOHN_3_TEACHING_SOURCES, verse, 1),
    };
  }

  return {
    items: [],
  };
}
