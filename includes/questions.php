<?php

declare(strict_types=1);

/** @return array<int, string> */
function dass_questions(): array
{
    return [
        1 => 'I found it hard to wind down.',
        2 => 'I was aware of dryness of my mouth.',
        3 => "I couldn't seem to experience any positive feeling at all.",
        4 => 'I experienced breathing difficulty (e.g., excessively rapid breathing, breathlessness).',
        5 => 'I found it difficult to work up the initiative to do things.',
        6 => 'I tended to over-react to situations.',
        7 => 'I experienced trembling (e.g., in the hands).',
        8 => 'I felt that I was using a lot of nervous energy.',
        9 => 'I was worried about situations in which I might panic and make a fool of myself.',
        10 => 'I felt that I had nothing to look forward to.',
        11 => 'I found myself getting agitated.',
        12 => 'I found it difficult to relax.',
        13 => 'I felt down-hearted and blue.',
        14 => 'I was intolerant of anything that kept me from getting on with what I was doing.',
        15 => 'I felt I was close to panic.',
        16 => 'I was unable to become enthusiastic about anything.',
        17 => "I felt I wasn't worth much as a person.",
        18 => 'I felt that I was rather touchy.',
        19 => 'I was aware of the action of my heart in the absence of physical exertion.',
        20 => 'I felt scared without any good reason.',
        21 => 'I felt that life was meaningless.',
    ];
}

/** @return array<int, string> */
function dass_options(): array
{
    return [
        0 => 'Did not apply to me at all',
        1 => 'Applied to me to some degree',
        2 => 'Applied to me to a considerable degree',
        3 => 'Applied to me very much',
    ];
}

/** @return array<int, string> */
function bfi_questions(): array
{
    $items = [
        1 => 'I see myself as someone who is talkative.',
        2 => 'I see myself as someone who tends to find fault with others.',
        3 => 'I see myself as someone who does a thorough job.',
        4 => 'I see myself as someone who is depressed, blue.',
        5 => 'I see myself as someone who is original and comes up with new ideas.',
        6 => 'I see myself as someone who is reserved.',
        7 => 'I see myself as someone who is helpful and unselfish with others.',
        8 => 'I see myself as someone who can be somewhat careless.',
        9 => 'I see myself as someone who is relaxed and handles stress well.',
        10 => 'I see myself as someone who is curious about many different things.',
        11 => 'I see myself as someone who is full of energy.',
        12 => 'I see myself as someone who starts quarrels with others.',
        13 => 'I see myself as someone who is a reliable worker.',
        14 => 'I see myself as someone who can be tense.',
        15 => 'I see myself as someone who is ingenious and a deep thinker.',
        16 => 'I see myself as someone who generates a lot of enthusiasm.',
        17 => 'I see myself as someone who has a forgiving nature.',
        18 => 'I see myself as someone who tends to be disorganized.',
        19 => 'I see myself as someone who worries a lot.',
        20 => 'I see myself as someone who has an active imagination.',
        21 => 'I see myself as someone who tends to be quiet.',
        22 => 'I see myself as someone who is generally trusting.',
        23 => 'I see myself as someone who tends to be lazy.',
        24 => 'I see myself as someone who is emotionally stable and not easily upset.',
        25 => 'I see myself as someone who is inventive.',
        26 => 'I see myself as someone who has an assertive personality.',
        27 => 'I see myself as someone who can be cold and aloof.',
        28 => 'I see myself as someone who perseveres until the task is finished.',
        29 => 'I see myself as someone who can be moody.',
        30 => 'I see myself as someone who values artistic and aesthetic experiences.',
        31 => 'I see myself as someone who is sometimes shy and inhibited.',
        32 => 'I see myself as someone who is considerate and kind to almost everyone.',
        33 => 'I see myself as someone who does things efficiently.',
        34 => 'I see myself as someone who remains calm in tense situations.',
        35 => 'I see myself as someone who prefers work that is routine.',
        36 => 'I see myself as someone who is outgoing and sociable.',
        37 => 'I see myself as someone who is sometimes rude to others.',
        38 => 'I see myself as someone who makes plans and follows through with them.',
        39 => 'I see myself as someone who gets nervous easily.',
        40 => 'I see myself as someone who likes to reflect and play with ideas.',
        41 => 'I see myself as someone who has few artistic interests.',
        42 => 'I see myself as someone who likes to cooperate with others.',
        43 => 'I see myself as someone who is easily distracted.',
        44 => 'I see myself as someone who is sophisticated in art, music, or literature.',
    ];
    $questions = [];
    foreach ($items as $index => $text) {
        $questions[21 + $index] = $text;
    }
    return $questions;
}

/** @return array<int, string> */
function bfi_options(): array
{
    return [
        1 => 'Disagree Strongly',
        2 => 'Disagree a Little',
        3 => 'Neither',
        4 => 'Agree a Little',
        5 => 'Agree Strongly',
    ];
}

/** @return array<int, string> */
function eqsq_questions(): array
{
    $items = [
        1 => 'I can clearly identify what I am feeling.',
        2 => 'I remain calm during stressful situations.',
        3 => 'I think before reacting emotionally.',
        4 => 'I understand why certain situations upset me.',
        5 => 'I recover quickly after emotional setbacks.',
        6 => 'I can control my anger appropriately.',
        7 => 'I stay motivated even when things become difficult.',
        8 => 'I can express my emotions in a healthy manner.',
        9 => "I can easily understand other people's feelings.",
        10 => 'I communicate comfortably with new people.',
        11 => 'I adjust well in different social environments.',
        12 => 'I work effectively in group activities.',
        13 => 'I resolve conflicts calmly and respectfully.',
        14 => 'People usually find me approachable.',
        15 => 'I understand social cues and body language well.',
        16 => 'I maintain healthy interpersonal relationships.',
    ];
    $questions = [];
    foreach ($items as $index => $text) {
        $questions[65 + $index] = $text;
    }
    return $questions;
}

/** @return array<int, string> */
function eqsq_options(): array
{
    return [
        1 => 'Disagree Strongly',
        2 => 'Disagree a Little',
        3 => 'Neutral',
        4 => 'Agree a Little',
        5 => 'Agree Strongly',
    ];
}

/** @return array<int, string> */
function home_questions(): array
{
    $items = [
        1 => 'I often feel that at least one of my parents does not understand me.',
        2 => 'My parents always force me to obey them even if what they are saying is not right.',
        3 => 'I have frequently had to keep quiet or leave the house in order to have peace at home.',
        4 => 'I feel that my friends have a happier home life than me.',
        5 => 'I do not like the type of work my father does.',
        6 => 'I often doubt if my parents love me.',
        7 => 'My parents often beat me.',
        8 => 'My parents criticize me without any reason.',
        9 => 'I feel that my parents teach me one thing but do the other thing.',
        10 => 'My parents love my brother or sister more than me.',
        11 => 'I sometimes feel that my parents are disappointed in me.',
        12 => 'My parents often find fault with my conduct.',
        13 => 'I feel that my parents are very strict with me.',
        14 => 'My parents have certain habits which irritate me.',
        15 => 'I sometimes love and sometimes hate my family members.',
    ];
    $questions = [];
    foreach ($items as $index => $text) {
        $questions[81 + $index] = $text;
    }
    return $questions;
}

/** @return array<int, string> */
function survey_questions(): array
{
    return dass_questions() + bfi_questions() + eqsq_questions() + home_questions();
}

/** @return array<int, string> */
function home_options(): array
{
    return [
        0 => 'Not True',
        1 => 'True',
    ];
}
