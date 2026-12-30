<?php

namespace App\Application\Teachings\Services;

/** Local API-owned Catholic teaching notes for John 3. */
class John3CatholicTeachingCatalog
{
    public static function records(string $language, string $version): array
    {
        $b = static fn (string $ref): array => ['source_name' => 'Bible', 'reference' => $ref, 'source_type' => 'bible'];
        $ccc = static fn (string $ref, string $url = 'https://www.vatican.va/content/catechism/en/part_two/section_two/chapter_one/article_1.html'): array => ['source_name' => 'Catechism of the Catholic Church', 'reference' => $ref, 'source_type' => 'catechism', 'source_url' => $url];
        $n = static function (int $verse, string $text, array $sources) use ($language, $version): array { return ['book' => 'john', 'chapter' => 3, 'verse' => $verse, 'language' => $language, 'version' => $version, 'summary' => $text, 'details' => null, 'tradition' => 'Catholic', 'references' => $sources, 'sources' => $sources]; };

        return [
            $n(0, 'Jesus teaches Nicodemus that entrance into God’s kingdom involves birth from water and Spirit. Catholic teaching connects this new birth with Baptism, through which a person is reborn in Christ and incorporated into the Church.', [$b('John 3:1-8'), $ccc('CCC 1213, 1215, 1238')]),
            $n(0, 'The chapter presents salvation as God’s gift through the Son and calls for a response of faith. Catholic teaching holds together God’s initiative, human freedom, and the call to live in the light.', [$b('John 3:14-21'), $ccc('CCC 604-605', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_two/article_3/iii_christ_jesus_only_son_of_god.html')]),
            $n(5, '“Born of water and the Spirit” is read by the Catholic Church in the light of Baptism. Baptism is not merely a symbol of personal resolve: the Church teaches that God gives new life through this sacrament.', [$b('John 3:5'), $ccc('CCC 1213, 1215, 1238')]),
            $n(8, 'The Spirit’s freedom is compared with the wind, which can be heard but not controlled. Christian life depends on grace and the Spirit’s action, not on human mastery of God.', [$b('John 3:8'), $ccc('CCC 683-686', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_8/i_the_joint_mission_of_the_son_and_the_spirit.html')]),
            $n(14, 'The bronze serpent becomes a scriptural image for Jesus being lifted up. Catholic preaching reads the Cross as the place where Christ’s self-giving brings salvation, not as a magical object or a denial of suffering.', [$b('John 3:14-15'), $b('Numbers 21:8-9'), $ccc('CCC 617', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_two/article_4/iv_he_died_crucified.html')]),
            $n(16, 'John 3:16 proclaims that God’s love comes first: the Father gives the Son for the world’s salvation. The verse belongs to a passage that calls people to faith and to the light.', [$b('John 3:16-21'), $ccc('CCC 604-605', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_two/article_3/iii_christ_jesus_only_son_of_god.html')]),
            $n(22, 'The baptismal activity around Jesus points toward the Church’s later sacramental mission, but John distinguishes Jesus from his disciples, who performed the baptizing in this scene.', [$b('John 3:22; 4:1-2'), $ccc('CCC 1223-1228')]),
            $n(30, 'John the Baptist’s joy at Jesus’ increase models Christian witness that points beyond itself. The Church’s mission is to announce Christ and help people encounter him.', [$b('John 3:27-30'), $ccc('CCC 849', 'https://www.vatican.va/content/catechism/en/part_one/section_two/chapter_three/article_9/paragraph_3_the_church_is_one%2C_holy%2C_catholic%2C_and_apostolic.html')]),
        ];
    }
}
