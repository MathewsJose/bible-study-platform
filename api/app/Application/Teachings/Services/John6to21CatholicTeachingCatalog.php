<?php

namespace App\Application\Teachings\Services;

/** Local, source-linked Catholic teaching catalog for John 6-21. */
class John6to21CatholicTeachingCatalog
{
    public static function records(int $chapter, string $language, string $version): array
    {
        $b = static fn (string $ref): array => ['source_name' => 'Bible', 'reference' => $ref, 'source_type' => 'bible'];
        $ccc = static fn (string $ref, string $url = 'https://www.vatican.va/content/catechism/en.html'): array => ['source_name' => 'Catechism of the Catholic Church', 'reference' => $ref, 'source_type' => 'catechism', 'source_url' => $url];
        $mag = static fn (string $name, string $ref, string $url): array => ['source_name' => $name, 'reference' => $ref, 'source_type' => 'magisterial_document', 'source_url' => $url];
        $n = static function (int $verse, string $text, array $sources) use ($chapter, $language, $version): array { return ['book' => 'john', 'chapter' => $chapter, 'verse' => $verse, 'language' => $language, 'version' => $version, 'summary' => $text, 'details' => null, 'tradition' => 'Catholic', 'references' => $sources, 'sources' => $sources]; };
        $eucharist = 'https://www.vatican.va/content/catechism/en/part_two/section_two/chapter_one/article_3/iii_the_eucharist_in_the_economy_of_salvation.index.html';
        $baptism = 'https://www.vatican.va/content/catechism/en/part_two/section_two/chapter_one/article_1.html';
        $spirit = 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_8/ii_the_name%2C_titles%2C_and_symbols_of_the_holy_spirit.html';
        $mission = 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_9/paragraph_3_the_church_is_one%2C_holy%2C_catholic%2C_and_apostolic.html';
        $sabbath = 'https://www.vatican.va/content/catechism/en/part_three/section_two/chapter_one/article_3/i_the_sabbath_day.index.html';
        $cross = 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_two/article_4/iv_he_died_crucified.html';
        $resurrection = 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_two/article_5/ii_the_third_day_he_rose_from_the_dead.html';
        $footwashing = 'https://www.vatican.va/roman_curia/congregations/ccdds/documents/rc_con_ccdds_doc_20160106_commento-decreto-lavanda-piedi_en.html';

        return match ($chapter) {
            6 => [
                $n(0, 'Catholic teaching reads the Bread of Life discourse in the light of the Eucharist. Jesus’ language about eating his flesh and drinking his blood is central to the Church’s teaching on the Real Presence and the gift of eternal life.', [$b('John 6:22-59'), $ccc('CCC 1336, 1374-1376', $eucharist)]),
                $n(0, 'The feeding sign points toward the superabundance of the Eucharistic bread. The Catechism explicitly connects the multiplication of loaves with the Eucharist and notes that the Cana sign announces Jesus’ glorification.', [$b('John 6:1-15'), $ccc('CCC 1335', $eucharist)]),
                $n(35, 'Jesus identifies himself as the bread of life. Catholic theology understands the Eucharist as communion with Christ, while the chapter also calls for faith in the one sent by the Father.', [$b('John 6:35-40'), $ccc('CCC 1324, 1406', $eucharist)]),
                $n(51, 'The discourse joins Christ’s self-gift with the life of the world. The Church reads this passage in the Eucharistic mystery and the sacrifice of Christ.', [$b('John 6:51-58'), $ccc('CCC 1365-1367', $eucharist)]),
            ],
            7 => [
                $n(0, 'Jesus’ invitation to the thirsty to come and drink is read in the light of the Spirit, whom John identifies as the living water promised to believers. Catholic teaching connects water imagery with the Spirit and Baptism.', [$b('John 7:37-39'), $ccc('CCC 694', $spirit)]),
                $n(0, 'The chapter’s disputes invite readers to discern Jesus through his teaching and works rather than judge by appearances or incomplete reports.', [$b('John 7:14-24, 40-52'), $ccc('CCC 156')]),
                $n(37, 'The living-water saying points to the Holy Spirit. The Church teaches that the Spirit gives new life and remains active in the sacramental life of the Church.', [$b('John 7:37-39'), $ccc('CCC 694, 1091', $spirit)]),
                $n(53, 'The story of the woman caught in adultery is received in the Church’s scriptural tradition, although its manuscript history is noted in modern Bible editions. Its scene holds mercy together with Jesus’ call to leave sin.', [$b('John 7:53-8:11'), $ccc('CCC 1847')]),
            ],
            8 => [
                $n(0, 'Jesus’ declaration that he is the light of the world belongs to John’s wider teaching about life, truth, and freedom. Catholic teaching calls Christ the light who reveals truth and frees people from darkness.', [$b('John 8:12; 8:31-36'), $ccc('CCC 2466, 1741')]),
                $n(0, 'The episode of the accused woman is read as a meeting of mercy and conversion: Jesus refuses condemnation as a spectacle but also tells her to leave sin. The Church holds forgiveness and moral transformation together.', [$b('John 8:1-11'), $ccc('CCC 1847, 1428')]),
                $n(12, 'Christ is the light who guides the faithful toward life. The image supports the Christian call to walk in truth and reject works of darkness.', [$b('John 8:12'), $ccc('CCC 2466')]),
                $n(31, 'Freedom in Christ is not simply doing whatever one wishes; Jesus links freedom with abiding in his word and being freed from sin.', [$b('John 8:31-36'), $ccc('CCC 1733, 1741')]),
            ],
            9 => [
                $n(0, 'The healing of the man born blind becomes a sign of Christ’s work and a lesson about spiritual sight. Jesus rejects the assumption that this man’s disability is punishment for personal sin.', [$b('John 9:1-41'), $ccc('CCC 1503-1505', 'https://www.vatican.va/content/catechism/en/part_two/section_two/chapter_two/article_5/ii_the_anointing_of_the_sick.html')]),
                $n(0, 'The man’s testimony grows as he is questioned, while the authorities’ certainty narrows. Catholic reflection sees discipleship as receiving Christ’s light and bearing witness to what God has done.', [$b('John 9:8-38'), $ccc('CCC 2466')]),
                $n(3, 'Jesus refuses to explain the man’s blindness as the result of his or his parents’ sin. Catholic pastoral teaching should never use this passage to blame a person for disability or illness.', [$b('John 9:1-3'), $ccc('CCC 1505')]),
                $n(7, 'The man washes at Siloam and returns seeing. The narrative sign can be read alongside Baptism’s imagery of illumination, while not confusing the physical healing with the sacrament itself.', [$b('John 9:6-11'), $ccc('CCC 1216', $baptism)]),
            ],
            10 => [
                $n(0, 'Jesus as the Good Shepherd reveals divine care, protection, and self-giving love. Catholic teaching also uses shepherd imagery for Christ and for the Church’s pastoral ministry.', [$b('John 10:1-18'), $ccc('CCC 754', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_9/paragraph_2_the_church_-_people_of_god%2C_body_of_christ%2C_temple_of_the_holy_spirit.html')]),
                $n(0, 'The chapter’s unity of the Father and Son is read within the Church’s Trinitarian faith: the Son is distinct from the Father and shares the one divine nature.', [$b('John 10:30'), $ccc('CCC 242, 253')]),
                $n(11, 'Jesus calls himself the Good Shepherd who lays down his life for the sheep. Catholic teaching sees this as a revelation of Christ’s freely offered saving death.', [$b('John 10:11-18'), $ccc('CCC 609, 614', $cross)]),
                $n(22, 'The Feast of Dedication recalls the rededication of the Temple. Jesus uses this festival setting to speak about his identity and the security of those who belong to him.', [$b('John 10:22-30'), $b('1 Maccabees 4:36-59'), $ccc('CCC 584')]),
            ],
            11 => [
                $n(0, 'Jesus’ raising of Lazarus is a sign pointing toward his own Resurrection and the promise of life beyond death. Catholic teaching distinguishes this return to mortal life from Christ’s definitive Resurrection and the future resurrection of the dead.', [$b('John 11:1-44'), $ccc('CCC 994, 646', $resurrection)]),
                $n(0, 'Jesus’ grief at Lazarus’ tomb reveals his real human emotion. Catholic faith confesses Christ as true God and true man, who shares human suffering and brings hope.', [$b('John 11:33-36'), $ccc('CCC 470, 478')]),
                $n(25, 'Jesus calls himself the Resurrection and the Life. Christian hope is grounded not in denial of death but in communion with Christ, who promises life to those who believe.', [$b('John 11:25-26'), $ccc('CCC 994, 1002', $resurrection)]),
                $n(43, 'Lazarus comes out of the tomb at Jesus’ command. The sign anticipates the Gospel’s central proclamation, while the Catechism distinguishes Lazarus’ restoration from the risen Christ who will die no more.', [$b('John 11:38-44'), $ccc('CCC 646', $resurrection)]),
            ],
            12 => [
                $n(0, 'Mary’s anointing and Jesus’ entry into Jerusalem prepare for the Passion. Catholic tradition reads the anointing in connection with Jesus’ burial and the entry as the humble kingship of the Messiah.', [$b('John 12:1-15'), $ccc('CCC 559, 611', $cross)]),
                $n(0, 'The grain of wheat that dies and bears fruit interprets Jesus’ death as self-giving that brings life. The image also calls disciples to serve rather than preserve status.', [$b('John 12:23-26'), $ccc('CCC 607, 618', $cross)]),
                $n(3, 'The anointing is linked by Jesus to the day of his burial. Catholic reflection sees the gesture as love offered to Christ as he approaches his saving Passion.', [$b('John 12:3-8'), $ccc('CCC 616-618', $cross)]),
                $n(24, 'The grain-of-wheat saying points to the fruitfulness of Jesus’ death and Resurrection. It is an image of Christian self-gift rooted in Christ’s unique saving act.', [$b('John 12:23-26'), $ccc('CCC 618', $cross)]),
            ],
            13 => [
                $n(0, 'Jesus washing the disciples’ feet gives a visible example of humble service and love. The Vatican says the Holy Thursday rite recalls both imitation of Jesus and the self-gift expressed by his service.', [$b('John 13:1-15'), $mag('Congregation for Divine Worship', 'Holy Thursday foot-washing commentary', $footwashing)]),
                $n(0, 'The new commandment to love as Jesus loves is a mark of Christian discipleship. Catholic teaching places charity at the center of the moral life and the life of the Church.', [$b('John 13:34-35'), $ccc('CCC 1823')]),
                $n(8, 'Peter’s resistance and Jesus’ response teach that disciples must receive Christ’s cleansing service before they can share in his mission.', [$b('John 13:6-10'), $ccc('CCC 606, 623', $cross)]),
                $n(34, 'Jesus gives the command to love one another after washing the disciples’ feet. The command calls Christians to practical, self-giving charity.', [$b('John 13:12-15, 34-35'), $ccc('CCC 1823, 2447')]),
            ],
            14 => [
                $n(0, 'Jesus consoles the disciples by promising the Spirit and assuring them of his continuing presence. Catholic teaching understands the mission of the Son and the Holy Spirit as inseparable in God’s plan of salvation.', [$b('John 14:15-27'), $ccc('CCC 689-690', $spirit)]),
                $n(0, 'Jesus as the way, truth, and life expresses his unique relationship with the Father and his role in salvation. Christian access to the Father is through Christ.', [$b('John 14:6'), $ccc('CCC 459, 662')]),
                $n(6, 'The Church confesses Jesus as the way to the Father. This is a central claim about Christ’s mediation and the communion he opens with God.', [$b('John 14:6'), $ccc('CCC 459')]),
                $n(26, 'The Holy Spirit, the Advocate, teaches and reminds the disciples of Jesus’ words. Catholic teaching sees the Spirit guiding the Church in faithful remembrance and understanding of Christ.', [$b('John 14:26'), $ccc('CCC 79, 111', $spirit)]),
            ],
            15 => [
                $n(0, 'Jesus is the true vine and the disciples are branches who must remain in him. Catholic teaching describes grace as God’s free gift that enables people to live and bear fruit in communion with Christ.', [$b('John 15:1-8'), $ccc('CCC 1996-2001')]),
                $n(0, 'The command to love one another is grounded in Jesus’ own love and self-giving. The chapter joins friendship with Christ to concrete love among disciples.', [$b('John 15:9-17'), $ccc('CCC 1823')]),
                $n(5, 'Apart from Christ, the disciples can do nothing that bears lasting fruit. Catholic theology understands grace as necessary for doing good and growing in holiness.', [$b('John 15:1-8'), $ccc('CCC 2001')]),
                $n(13, 'Jesus names the laying down of one’s life for friends as the greatest love. His words anticipate his Passion, which the Church confesses as the supreme act of self-giving love.', [$b('John 15:13'), $ccc('CCC 609, 614', $cross)]),
            ],
            16 => [
                $n(0, 'Jesus promises the Spirit of truth, who will guide the disciples and bear witness to Christ. Catholic teaching sees the Holy Spirit as the principal agent who continues the Church’s mission.', [$b('John 16:7-15'), $ccc('CCC 729, 852', $mission)]),
                $n(0, 'The chapter holds grief and hope together: Jesus does not deny the disciples’ sorrow but promises joy rooted in his victory. Christian hope is grounded in the Paschal mystery.', [$b('John 16:20-33'), $ccc('CCC 989, 1817', $resurrection)]),
                $n(13, 'The Spirit guides the disciples into truth by communicating what belongs to Christ. The Church understands this guidance within the Spirit’s mission to make Christ present and known.', [$b('John 16:12-15'), $ccc('CCC 687, 729', $spirit)]),
                $n(33, 'Jesus promises peace amid tribulation. Catholic teaching locates peace in reconciliation with God and the victory of Christ, not in the absence of all suffering.', [$b('John 16:33'), $ccc('CCC 2305')]),
            ],
            17 => [
                $n(0, 'Jesus prays for his disciples and for those who will believe through their word. The chapter presents unity as a gift and a mission, so the world may recognize the Father’s sending of the Son.', [$b('John 17:20-23'), $ccc('CCC 820', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_9/paragraph_3_the_church_is_one%2C_holy%2C_catholic%2C_and_apostolic.html')]),
                $n(0, 'Jesus’ prayer expresses his communion with the Father and his care for the disciples. Catholic prayer participates in Christ’s prayer and is directed to the Father in the Holy Spirit.', [$b('John 17:1-26'), $ccc('CCC 2602, 2746')]),
                $n(3, 'Eternal life is knowing the Father and the Son he sent. Catholic teaching understands this knowledge as personal communion with God, begun in faith and fulfilled in eternal life.', [$b('John 17:3'), $ccc('CCC 1023')]),
                $n(21, 'Jesus prays that his followers may be one. The Church works toward Christian unity through prayer, conversion, dialogue, and shared witness.', [$b('John 17:20-23'), $ccc('CCC 820-822', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_9/paragraph_3_the_church_is_one%2C_holy%2C_catholic%2C_and_apostolic.html')]),
            ],
            18 => [
                $n(0, 'The arrest and hearing before Pilate show Jesus’ Passion unfolding under Roman rule. Catholic teaching reads the Passion as freely accepted by Christ for human salvation, while historical responsibility belongs to particular actors and authorities, not to an entire people.', [$b('John 18:1-40'), $ccc('CCC 595-598', $cross)]),
                $n(0, 'Jesus’ kingship is not grounded in worldly coercion. His testimony to truth in the face of political power prepares for the crucifixion and the paradox of the Cross.', [$b('John 18:33-38'), $ccc('CCC 440, 559')]),
                $n(27, 'Peter’s denial shows human weakness, while the Gospel later narrates his restoration. Catholic teaching understands repentance as a return to Christ’s mercy and a renewed call to discipleship.', [$b('John 18:15-18, 25-27; 21:15-19'), $ccc('CCC 1428')]),
                $n(37, 'Jesus says he came to testify to the truth. Christian discipleship requires listening to his voice and bearing witness with integrity.', [$b('John 18:37'), $ccc('CCC 2466')]),
            ],
            19 => [
                $n(0, 'The crucifixion is the central saving act of the Passion. Catholic teaching confesses that Christ freely offered himself in love and that his sacrifice is unique and definitive.', [$b('John 19:16-37'), $ccc('CCC 616-618', $cross)]),
                $n(0, 'John presents the Cross with royal imagery and scriptural fulfillment. Catholic theology sees the Cross not as defeat but as the revelation of Christ’s obedient love and victory over sin.', [$b('John 19:1-30'), $ccc('CCC 550, 618', $cross)]),
                $n(25, 'At the Cross, Jesus entrusts his mother and the beloved disciple to one another. Catholic tradition sees Mary’s place in the life of the Church in light of this scene and the wider Gospel witness.', [$b('John 19:25-27'), $ccc('CCC 964-970')]),
                $n(30, '“It is finished” marks the completion of Jesus’ mission in John’s account. The Church understands Christ’s sacrifice as accomplishing redemption once for all, made present sacramentally in the Eucharist.', [$b('John 19:28-30'), $ccc('CCC 613-614', $cross), $ccc('CCC 1366', $eucharist)]),
            ],
            20 => [
                $n(0, 'The Resurrection is the foundation of Christian faith. Catholic teaching confesses it as a real event in history that also transcends history, and as the source of the future resurrection of the faithful.', [$b('John 20:1-29'), $ccc('CCC 638-644', $resurrection)]),
                $n(0, 'Mary Magdalene is commissioned to announce the risen Lord to the disciples. The Gospel gives her an essential witness role in the Easter proclamation.', [$b('John 20:11-18'), $ccc('CCC 641', $resurrection)]),
                $n(17, 'Jesus sends Mary to tell the disciples. Her testimony becomes part of the apostolic proclamation that Christ is risen and returns to the Father.', [$b('John 20:17-18'), $ccc('CCC 641', $resurrection)]),
                $n(29, 'Jesus blesses those who believe without having seen him. The Church’s faith is not blind invention but trust in apostolic witness and the signs recorded in Scripture.', [$b('John 20:29-31'), $ccc('CCC 156')]),
            ],
            21 => [
                $n(0, 'The risen Jesus restores Peter and entrusts him with care for the flock. Catholic teaching reads this alongside the New Testament’s wider witness to Peter’s pastoral responsibility and the apostolic ministry.', [$b('John 21:15-19'), $ccc('CCC 552, 881', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_9/paragraph_4_the_church_is_apostolic.html')]),
                $n(0, 'The breakfast by the lake shows the risen Christ meeting disciples in ordinary work and shared food. The meal is not itself identified as the Eucharist, though it resonates with the Gospel’s wider meal and communion themes.', [$b('John 21:9-14'), $ccc('CCC 1329', $eucharist)]),
                $n(15, 'Jesus’ three questions give Peter an opportunity to affirm love and receive a pastoral commission after his three denials. Catholic tradition sees forgiveness and mission joined in this restoration.', [$b('John 18:15-27; 21:15-19'), $ccc('CCC 553, 1428')]),
                $n(17, 'The command to feed and tend Jesus’ sheep describes pastoral care as service belonging to Christ. Church authority is understood as a ministry exercised in his name and for the good of the flock.', [$b('John 21:15-17'), $ccc('CCC 874, 881', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_9/paragraph_4_the_church_is_apostolic.html')]),
            ],
            default => [],
        };
    }
}
