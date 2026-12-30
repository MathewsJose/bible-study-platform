<?php

namespace App\Application\Teachings\Services;

/** API-owned John 1 Catholic teaching records, also used to seed MongoDB. */
class John1CatholicTeachingCatalog
{
    /** @return array<int, array<string, mixed>> */
    public static function records(string $language, string $version): array
    {
        $bible = static fn (string $reference): array => [
            'source_name' => 'Bible',
            'reference' => $reference,
            'source_type' => 'bible',
        ];
        $ccc = static fn (string $reference): array => [
            'source_name' => 'Catechism of the Catholic Church',
            'reference' => $reference,
            'source_type' => 'catechism',
            'source_url' => 'https://www.vatican.va/archive/ENG0015/_INDEX.HTM',
        ];
        $note = static function (int $verse, string $content, array $sources) use ($language, $version): array {
            return [
                'book' => 'john',
                'chapter' => 1,
                'verse' => $verse,
                'language' => $language,
                'version' => $version,
                'summary' => $content,
                'details' => null,
                'tradition' => 'Catholic',
                'references' => $sources,
                'sources' => $sources,
            ];
        };

        return [
            $note(0, 'Catholic teaching reads John 1 as one of the clearest biblical witnesses to Christ’s true divinity and true humanity, especially in the confession that the Word became flesh.', [$bible('John 1:1-18'), $ccc('CCC 241-242; 454; 461-463')]),
            $note(0, 'The Church uses John 1:14 to articulate the doctrine of the Incarnation: the Son of God assumed human nature for our salvation.', [$bible('John 1:14'), $ccc('CCC 461-463')]),
            $note(0, 'John 1 also shapes Catholic teaching on divine adoption, since believers who receive Christ are made children of God by grace rather than by natural descent.', [$bible('John 1:12-13'), $ccc('CCC 1996-1997')]),
            $note(0, 'The chapter models Christian discipleship as witness, invitation, and abiding with Jesus, especially in the examples of John the Baptist, Andrew, Philip, and Nathanael.', [$bible('John 1:6-51'), $ccc('CCC 425-427')]),
            $note(1, 'The Church reads “the Word was God” as witness to the Son’s full divinity: the Word is distinct from the Father and shares the one divine nature, as confessed in the Nicene Creed.', [$bible('John 1:1'), $ccc('CCC 241-242')]),
            $note(3, 'Catholic teaching sees creation as the work of the one Triune God: all things are created through the eternal Word, with the creative action of the Son and the Holy Spirit inseparable from the Father.', [$bible('John 1:3'), $ccc('CCC 291-292')]),
            $note(4, 'Christ is life and light for the world. The Catechism connects John’s language of “light” with the truth made manifest in Jesus, who calls people out of darkness and into life with God.', [$bible('John 1:4'), $ccc('CCC 2466')]),
            $note(5, 'The Church proclaims that evil and sin do not have the final word: Christ’s saving work frees humanity from sin and death, even while the struggle against evil continues in human history.', [$bible('John 1:5'), $ccc('CCC 421')]),
            $note(12, 'The Church teaches that Christ grants believers real adoption as children of God, a grace deepened sacramentally in Baptism and lived through faith.', [$bible('John 1:12'), $ccc('CCC 1996')]),
            $note(12, 'This new birth is a gift of grace, not a status earned by ancestry or achievement. Through Baptism, Christians share in Christ’s life and are brought into the life of the Trinity.', [$bible('John 1:12-13'), $ccc('CCC 1996-1997')]),
            $note(14, 'The Catechism teaches that “the Word became flesh” reveals the mystery of the Incarnation: the Son truly took on human nature to save, heal, and elevate humanity.', [$bible('John 1:14'), $ccc('CCC 461-463')]),
            $note(14, 'Catholic tradition also sees in this verse the revelation of Christ as the new dwelling of God among his people, fulfilling the old covenant signs of divine presence.', [$bible('John 1:14'), $bible('Exodus 25:8'), $ccc('CCC 1094')]),
            $note(14, 'The Incarnation means the Son truly assumed human nature. Jesus is not a mixture of God and humanity: he is one divine Person, true God and true man.', [$bible('John 1:14'), $ccc('CCC 464-469')]),
            $note(16, '“Grace upon grace” has long been read as the superabundance of life given in Christ, surpassing what humanity could attain on its own.', [$bible('John 1:16'), $ccc('CCC 1996')]),
            $note(16, 'Catholic teaching describes grace as God’s free and undeserved gift, by which people are healed, made holy, and invited to share in God’s life.', [$bible('John 1:16'), $ccc('CCC 1996-1999')]),
            $note(17, 'Catholic interpretation does not oppose Moses to Christ as false versus true, but sees the law fulfilled and brought to completion in Christ’s grace and truth.', [$bible('John 1:17'), $ccc('CCC 1961-1964')]),
            $note(17, 'The Catechism teaches that the Law prepared Israel for Christ. Jesus fulfils it and brings its meaning to completion; this is not a rejection of the Jewish Scriptures.', [$bible('John 1:17'), $ccc('CCC 578; 1961-1964')]),
            $note(18, 'Because the Son is uniquely with the Father, Jesus makes the unseen God known. Catholic teaching calls Christ the definitive revelation of the Father, while recognizing that God remains greater than any human description.', [$bible('John 1:18'), $ccc('CCC 65')]),
            $note(29, 'John’s title “Lamb of God” is central to Catholic sacrificial theology and is echoed in the liturgy before Holy Communion.', [$bible('John 1:29'), $ccc('CCC 608')]),
            $note(29, 'Before Communion, the Mass repeats John the Baptist’s words, “Behold the Lamb of God.” The liturgy connects this Gospel image with Christ the Redeemer and the Eucharistic celebration.', [$bible('John 1:29'), $ccc('CCC 608; 613'), [
                'source_name' => 'Pope Francis, General Audience (14 March 2018)',
                'reference' => 'The Lamb of God in the Eucharistic liturgy',
                'source_type' => 'magisterial_document',
                'source_url' => 'https://www.vatican.va/content/francesco/en/audiences/2018/documents/papa-francesco_20180314_udienza-generale.html',
            ]]),
            $note(34, 'John the Baptist’s testimony that Jesus is the Son of God stands as an early witness to Christ’s divine identity.', [$bible('John 1:34'), $ccc('CCC 444')]),
            $note(34, 'The Catechism notes that “Son of God” is not merely an honorary title: Jesus is Son by nature, eternally related to the Father, and consubstantial with him.', [$bible('John 1:34'), $ccc('CCC 441-445')]),
            $note(39, 'The invitation to “come and see” is often used in Catholic spirituality as a pattern of vocation and discipleship grounded in encounter before explanation.', [$bible('John 1:39')]),
            $note(39, 'Andrew’s response later in the chapter models evangelization: having encountered Jesus, he brings another person to him. The Church describes proclaiming Christ as central to passing on the faith.', [$bible('John 1:35-42'), $ccc('CCC 425-427')]),
            $note(42, 'Jesus’ renaming of Simon as Cephas is read within Catholic tradition as part of the apostolic foundation that culminates in Peter’s visible pastoral role.', [$bible('John 1:42'), $ccc('CCC 552')]),
            $note(49, 'Nathanael’s confession joins royal and divine titles, showing how recognition of Jesus grows through encounter and revelation.', [$bible('John 1:49'), $ccc('CCC 443')]),
            $note(51, 'Catholic theology sees the Son of Man here as the definitive mediator between God and humanity, the one in whom heaven and earth are reconciled.', [$bible('John 1:51'), $ccc('CCC 480')]),
            $note(51, 'The Church confesses that Christ’s divine and human natures are united in one Person. This helps frame the verse’s image of Jesus as the meeting point between God and humanity.', [$bible('John 1:51'), $ccc('CCC 480')]),
        ];
    }
}
