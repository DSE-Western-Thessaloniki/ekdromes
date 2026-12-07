<?php

namespace App\Services;

use App\Enums\ExcursionStatus;
use App\Models\Excursion;
use App\Models\School;
use App\Models\SchoolYear;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class ExcursionService
{
    /**
     * Γενικός τίτλος που ομαδοποιεί όλες τις εκδρομές άρθρου 11.
     */
    public const ARTICLE_11_GENERAL_TITLE = 'Εκπαιδευτικές επισκέψεις στο εξωτερικό στο πλαίσιο ευρωπαϊκών προγραμμάτων, διεθνών προγραμμάτων και λοιπών εκπαιδευτικών δράσεων';

    /**
     * Οι ήδη υπάρχουσες εκδρομές άρθρου 11 που ομαδοποιούνται κάτω από τον γενικό τίτλο.
     *
     * @var list<string>
     */
    public const ARTICLE_11_TYPES = [
        'Εκπαιδευτικών ανταλλαγών σε συνέχεια διακρατικών συμφωνιών/μνημονίων συνεργασίας/εκτελεστικών προγραμμάτων',
        'Αδελφοποιήσεων',
        'Εκπαιδευτικών προγραμμάτων της Γενικής Γραμματείας Θρησκευμάτων',
        'Ευρωπαϊκών προγραμμάτων δραστηριοτήτων/προγραμμάτων που δε γίνονται στο πλαίσιο του ευρωπαϊκού προγράμματος Erasmus',
        'Προγραμμάτων διεθνών οργανισμών',
        'Συμμετοχών σε διεθνείς συναντήσεις, συνέδρια, ημερίδες, διαγωνισμούς, μαθητικές επιστημονικές ολυμπιάδες και άλλες διεθνής εκδηλώσεις',
        'Προσκλήσεις σχολείων της περ.α του άρθρου 3 του ν. 4415/2016 (Α΄ 159)',
        'Βράβευσης με ταξίδι στο εξωτερικό κατόπιν συμμετοχής σε διαγωνιστική διαδικασία εγκεκριμένη από το Υπουργείο Παιδείας',
        'Πιλοτικών προγραμμάτων διεθνών σχολικών δικτύων που εγκρίνονται ή συντονίζονται από το Υπουργείο Παιδείας',
        'Επισκέψεων σε ερευνητικά κέντρα, εκπαιδευτικά ιδρύματα, πανεπιστήμια, κέντρα πολιτισμού και/ή αθλητισμού',
        'Επισκέψεων σε ευρωπαϊκούς θεσμούς/διεθνείς οργανώσεις κατόπιν σχετικής πρόσκλησης και αποδοχής τυχόν αιτήματος από το διεθνή οργανισμό',
    ];

    /**
     * @var SchoolYear|null
     */
    public $currentYear;

    public function __construct(?SchoolYear $currentYear = null)
    {
        $this->currentYear = $currentYear ?? SchoolYear::getSessionCurrent();
    }

    public function getCurrentYear(): SchoolYear
    {
        return $this->currentYear;
    }

    /**
     * @return array<string, array<string, string|int|string[]>>
     */
    public function getExcursionTypes(?School $school = null): array
    {
        $types = [
            'Σχολικός Περίπατος' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 1,
                'legislation' => 'Άρθρο 4 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/peripatos/'),
            ],
            'Διδακτική επίσκεψη' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 1,
                'legislation' => 'Άρθρο 5 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/didaktikes/'),
            ],
            'Εκπαιδευτική επίσκεψη μέσω προγράμματος(περιβαλλοντικό/πολιτισμικό) στο εσωτερικό' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 1,
                'legislation' => 'Άρθρο 6 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/programma_esoteriko/'),
            ],
            'Εκπαιδευτικές επισκέψεις στο ΕΞΩΤΕΡΙΚΟ στο πλαίσιο εγκεκριμένων εκπαιδευτικών προγραμμάτων σχολικών δραστηριοτήτων' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 6 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/programmata_ejoteriko/'),
            ],
            'Εκπαιδευτική εκδρομή στο εσωτερικό' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 2,
                'legislation' => 'Άρθρο 7 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/ekp_esoteriko/'),
            ],
            'Εκπαιδευτική εκδρομή στο εξωτερικό' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 2,
                'legislation' => 'Άρθρο 7 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/ekp_ejot/'),
            ],
            'Ημερήσια δίχως διανυκτέρευση' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 1,
                'legislation' => 'Άρθρο 8 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/hmerisiaxoris/'),
            ],
            'Πολυήμερη τελευταίας τάξης στο εσωτερικό' => [
                'category' => '',
                'school_types' => ['ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 2,
                'legislation' => 'Άρθρο 8 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/pollesesot/'),
            ],
            'Πολυήμερη τελευταίας τάξης στο εξωτερικό' => [
                'category' => '',
                'school_types' => ['ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 2,
                'legislation' => 'Άρθρο 8 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/pollesejot/'),
            ],
            'Συμμετοχή μαθητών/τριών σε διαγωνισμούς/εκδηλώσεις εσωτερικού' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 1,
                'legislation' => 'Άρθρο 9 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/diagon/'),
            ],
            'Επίσκεψη στη Βουλή των Ελλήνων' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 2,
                'legislation' => 'Άρθρο 10 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/vouli/'),
            ],
            self::ARTICLE_11_GENERAL_TITLE => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Εκπαιδευτικών ανταλλαγών σε συνέχεια διακρατικών συμφωνιών/μνημονίων συνεργασίας/εκτελεστικών προγραμμάτων' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Αδελφοποιήσεων' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/adel/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Εκπαιδευτικών προγραμμάτων της Γενικής Γραμματείας Θρησκευμάτων' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Ευρωπαϊκών προγραμμάτων δραστηριοτήτων/προγραμμάτων που δε γίνονται στο πλαίσιο του ευρωπαϊκού προγράμματος Erasmus' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Προγραμμάτων διεθνών οργανισμών' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/diagon/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Συμμετοχών σε διεθνείς συναντήσεις, συνέδρια, ημερίδες, διαγωνισμούς, μαθητικές επιστημονικές ολυμπιάδες και άλλες διεθνής εκδηλώσεις' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Προσκλήσεις σχολείων της περ.α του άρθρου 3 του ν. 4415/2016 (Α΄ 159)' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Βράβευσης με ταξίδι στο εξωτερικό κατόπιν συμμετοχής σε διαγωνιστική διαδικασία εγκεκριμένη από το Υπουργείο Παιδείας' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Πιλοτικών προγραμμάτων διεθνών σχολικών δικτύων που εγκρίνονται ή συντονίζονται από το Υπουργείο Παιδείας' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Επισκέψεων σε ερευνητικά κέντρα, εκπαιδευτικά ιδρύματα, πανεπιστήμια, κέντρα πολιτισμού και/ή αθλητισμού' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Επισκέψεων σε ευρωπαϊκούς θεσμούς/διεθνείς οργανώσεις κατόπιν σχετικής πρόσκλησης και αποδοχής τυχόν αιτήματος από το διεθνή οργανισμό' => [
                'category' => '(Μέσω ευρωπαϊκών ή διεθνών δράσεων)',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 4,
                'legislation' => 'Άρθρο 11 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/'),
                'legislation_special_files' => fn () => $this->getExcursionTypeFiles('nomoi/europ/eidika/'),
            ],
            'Μετακίνηση μαθητών-τριών και εκπαιδευτικών με πρόγραμμα ERASMUS+' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 5,
                'legislation' => 'Άρθρο 12 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/erasmus2/'),
            ],
            'Μετακίνηση εκπαιδευτικών με πρόγραμμα ERASMUS+' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 5,
                'legislation' => 'Άρθρο 12 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/erasmus1/'),
            ],
            'Συμμετοχή μαθητών/τριών σε Σχολικές Αθλητικές Δραστηριότητες - Αγώνες' => [
                'category' => '',
                'school_types' => ['ΓΥΜΝΑΣΙΟ', 'ΛΥΚΕΙΟ', 'ΕΠΑΛ', 'ΕΚ'],
                'min_files' => 2,
                'legislation' => 'Άρθρο 13 της Υ.Α. 109113/ΓΔ4/19-8-2026, (ΦΕΚ 5237/τ.Β\'/19-08-2026)',
                'legislation_files' => fn () => $this->getExcursionTypeFiles('nomoi/athletic/'),
            ],
        ];

        if ($school === null) {
            return $types;
        }

        return array_filter(
            $types,
            fn (array $type): bool => in_array($school->typos_sxoleiou, $type['school_types'], true)
        );
    }

    /**
     * Οι τύποι εκδρομών που επιτρέπεται να επιλεχθούν για νέα εκδρομή.
     * Οι εκδρομές άρθρου 11 έχουν ομαδοποιηθεί κάτω από τον γενικό τίτλο και
     * δεν εμφανίζονται ξεχωριστά, παραμένουν όμως διαθέσιμες για παλαιότερες εγγραφές.
     *
     * @return array<string, array<string, string|int|string[]>>
     */
    public function getSelectableExcursionTypes(?School $school = null): array
    {
        return array_diff_key(
            $this->getExcursionTypes($school),
            array_flip(self::ARTICLE_11_TYPES),
        );
    }

    /**
     * @param  string  $type  Το είδος της εκδρομής ως αποθηκευμένο σε μια παλαιότερη εγγραφή
     */
    public static function isLegacyArticle11Type(string $type): bool
    {
        return in_array($type, self::ARTICLE_11_TYPES, true);
    }

    /**
     * Οι επιλογές του checkboxset με τους τίτλων των εκδρομών άρθρου 11.
     *
     * @return list<array{id: string, value: string}>
     */
    public static function article11CheckboxOptions(): array
    {
        return array_map(
            fn (int $index, string $title): array => ['id' => "e11_$index", 'value' => $title],
            range(1, count(self::ARTICLE_11_TYPES)),
            self::ARTICLE_11_TYPES,
        );
    }

    private function getExcursionTypeFiles(string $path): array
    {
        $files = File::glob(public_path("storage/$path").'*.{pdf,doc,docx}', GLOB_BRACE);
        $files = array_map(fn ($file) => Str::after($file, public_path('storage/')), $files);

        return $files;
    }

    public function getExcursionsForSchool(School $school): Collection
    {
        return Excursion::where('school_id', $school->id)
            ->where('school_year_id', $this->currentYear->id)
            ->orderBy('id', 'desc')
            ->get();
    }

    public function getAllExcursions(): Collection
    {
        return Excursion::where('school_year_id', $this->currentYear->id)
            ->with('school')
            ->orderBy('id', 'desc')
            ->get();
    }

    public function getExcursionsQuery(?int $schoolId = null)
    {
        return Excursion::where('excursions.school_year_id', $this->currentYear->id)
            ->when($schoolId, function (Builder $query) use ($schoolId): void {
                $query->where('excursions.school_id', $schoolId);
            })
            ->with('school');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Excursion
    {
        $school = Session::get('school');
        if (! $school) {
            if (Session::get('cas_model_category') === 'user') {
                $school = School::find(Session::get('admin_selected_school'));
            } else {
                throw new Exception('Δεν επιτρέπεται η δημιουργία εκδρομής');
            }
        }

        $data['school_id'] = $school->id;
        $data['school_year_id'] = $this->currentYear->id;
        $data['status'] = 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ';

        return Excursion::create($data);
    }

    public function update(Excursion $excursion, array $data): Excursion
    {
        $excursion->update($data);

        return $excursion->fresh();
    }

    public function delete(Excursion $excursion): bool
    {
        if ($excursion->isDraft() && ! $excursion->hasProtocol()) {
            return $excursion->delete();
        }

        return false;
    }

    /**
     * @return 'ar_prot_sxoleiou'[]|'onoma_ypografonta'[]|'prosfonisi_ypografonta'[]|'hmera_diavivastikou'[]
     */
    public function validateSubmissionRequirements(Excursion $excursion): array
    {
        $required = [
            'ar_prot_sxoleiou',
            'onoma_ypografonta',
            'prosfonisi_ypografonta',
            'hmera_diavivastikou',
        ];

        $missing = [];

        foreach ($required as $field) {
            $value = trim((string) ($excursion->{$field} ?? ''));

            if ($value === '') {
                $missing[] = $field;
            }
        }

        $attributes = new ExcursionFieldMap()->attributes();

        foreach ($attributes as $key => $attribute) {
            $idx = array_search($key, $missing);

            if ($idx === false) {
                continue;
            }
            $missing[$idx] = $attribute;
        }

        return $missing;
    }

    public function canSubmit(Excursion $excursion): bool
    {
        return empty($this->validateSubmissionRequirements($excursion));
    }

    public function submit(Excursion $excursion, string $protocolNumber): Excursion
    {
        $excursion->update([
            'status' => ExcursionStatus::SUBMITTED,
            'ar_prot' => $protocolNumber,
            'submit_datetime' => now(),
        ]);

        return $excursion->fresh();
    }

    public function getSchoolYearOptions(): array
    {
        return SchoolYear::orderBy('sxoliko_etos', 'desc')->get();
    }

    public function formComponent(Excursion|string $excursion): string
    {
        $subject = $excursion;
        if ($excursion instanceof Excursion) {
            $subject = $excursion->eidos_ekdromis;
        }

        return match ($subject) {
            'Σχολικός Περίπατος' => 'excursion.form.peripatos',
            'Ημερήσια δίχως διανυκτέρευση' => 'excursion.form.hmerisiaxoris',
            'Πολυήμερη τελευταίας τάξης στο εσωτερικό' => 'excursion.form.pollesesot',
            'Πολυήμερη τελευταίας τάξης στο εξωτερικό' => 'excursion.form.pollesejot',
            'Εκπαιδευτική επίσκεψη μέσω προγράμματος(περιβαλλοντικό/πολιτισμικό) στο εσωτερικό' => 'excursion.form.programma_esoteriko',
            'Εκπαιδευτικές επισκέψεις στο ΕΞΩΤΕΡΙΚΟ στο πλαίσιο εγκεκριμένων εκπαιδευτικών προγραμμάτων σχολικών δραστηριοτήτων' => 'excursion.form.programmata_ejoteriko',
            'Εκπαιδευτική εκδρομή στο εσωτερικό' => 'excursion.form.ekp_esoteriko',
            'Εκπαιδευτική εκδρομή στο εξωτερικό' => 'excursion.form.ekp_ejot',
            'Διδακτική επίσκεψη' => 'excursion.form.didaktikes',
            'Επίσκεψη στη Βουλή των Ελλήνων' => 'excursion.form.vouli',
            'Συμμετοχή μαθητών/τριών σε διαγωνισμούς/εκδηλώσεις εσωτερικού' => 'excursion.form.diagon',
            self::ARTICLE_11_GENERAL_TITLE,
            'Εκπαιδευτικών ανταλλαγών σε συνέχεια διακρατικών συμφωνιών/μνημονίων συνεργασίας/εκτελεστικών προγραμμάτων',
            'Αδελφοποιήσεων',
            'Εκπαιδευτικών προγραμμάτων της Γενικής Γραμματείας Θρησκευμάτων',
            'Ευρωπαϊκών προγραμμάτων δραστηριοτήτων/προγραμμάτων που δε γίνονται στο πλαίσιο του ευρωπαϊκού προγράμματος Erasmus',
            'Προγραμμάτων διεθνών οργανισμών',
            'Συμμετοχών σε διεθνείς συναντήσεις, συνέδρια, ημερίδες, διαγωνισμούς, μαθητικές επιστημονικές ολυμπιάδες και άλλες διεθνής εκδηλώσεις',
            'Προσκλήσεις σχολείων της περ.α του άρθρου 3 του ν. 4415/2016 (Α΄ 159)',
            'Βράβευσης με ταξίδι στο εξωτερικό κατόπιν συμμετοχής σε διαγωνιστική διαδικασία εγκεκριμένη από το Υπουργείο Παιδείας',
            'Πιλοτικών προγραμμάτων διεθνών σχολικών δικτύων που εγκρίνονται ή συντονίζονται από το Υπουργείο Παιδείας',
            'Επισκέψεων σε ερευνητικά κέντρα, εκπαιδευτικά ιδρύματα, πανεπιστήμια, κέντρα πολιτισμού και/ή αθλητισμού',
            'Επισκέψεων σε ευρωπαϊκούς θεσμούς/διεθνείς οργανώσεις κατόπιν σχετικής πρόσκλησης και αποδοχής τυχόν αιτήματος από το διεθνή οργανισμό' => 'excursion.form.europ',
            'Μετακίνηση μαθητών-τριών και εκπαιδευτικών με πρόγραμμα ERASMUS+' => 'excursion.form.erasmus2',
            'Μετακίνηση εκπαιδευτικών με πρόγραμμα ERASMUS+' => 'excursion.form.erasmus1',
            'Συμμετοχή μαθητών/τριών σε Σχολικές Αθλητικές Δραστηριότητες - Αγώνες' => 'excursion.form.athletic',
            default => '',
        };
    }

    public function getLastSigner(): string
    {
        $school = SchoolService::getActiveSchool();

        $excursion = $school->excursions()->submitted()->orderBy('id', 'desc')->first();

        if ($excursion) {
            return $excursion->onoma_ypografonta;
        }

        return '';
    }

    public function validateEscort(Excursion $excursion): bool
    {
        if ($excursion->eidos_ekdromis === 'Σχολικός Περίπατος' ||
            $excursion->eidos_ekdromis === 'Μετακίνηση εκπαιδευτικών με πρόγραμμα ERASMUS+' ||
            $excursion->eidos_ekdromis === 'Εκπαιδευτικές επισκέψεις στο εξωτερικό στο πλαίσιο ευρωπαϊκών προγραμμάτων, διεθνών προγραμμάτων και λοιπών εκπαιδευτικών δράσεων' ||
            $excursion->eidos_ekdromis === 'Εκπαιδευτική εκδρομή στο εξωτερικό' ||
            $excursion->eidos_ekdromis === 'Πολυήμερη τελευταίας τάξης στο εξωτερικό') {
            return true;
        }

        $escortCount = $excursion->plithos_synodoi;

        // Εφαρμόζουμε διαφορετικό τρόπο μέτρησης των συνοδών για τις εκδρομές Erasmus, καθώς οι συνοδοί καταγράφονται σε διαφορετικά πεδία.
        if ($excursion->onomata_synodoi !== null) { // Δεν είναι εκδρομή Erasmus, χρησιμοποιούμε το πεδίο onomata_synodoi για να μετρήσουμε τους συνοδούς.
            $escortNames = explode("\n", $excursion->onomata_synodoi);
            $escortNamesCount = collect($escortNames)
                ->filter(fn ($name) => trim($name) !== '')
                ->count();

            return $escortCount === $escortNamesCount;
        }

        $erasmusEscortNames = $excursion->erasmus_lista_kathig_kaieidikotita;
        $erasmusEscortNamesCount = collect(explode("\n", $erasmusEscortNames))
            ->filter(fn ($name) => trim($name) !== '')
            ->count();

        return $escortCount === $erasmusEscortNamesCount;
    }

    public function validateExcursionNumber(Excursion $excursion): bool
    {
        if ($excursion->eidos_ekdromis === 'Μετακίνηση εκπαιδευτικών με πρόγραμμα ERASMUS+' ||
            $excursion->eidos_ekdromis === 'Μετακίνηση μαθητών-τριών και εκπαιδευτικών με πρόγραμμα ERASMUS+' ||
            $excursion->eidos_ekdromis === 'Συμμετοχή μαθητών/τριών σε διαγωνισμούς/εκδηλώσεις εσωτερικού' ||
            $excursion->eidos_ekdromis === 'Εκπαιδευτικές επισκέψεις στο εξωτερικό στο πλαίσιο ευρωπαϊκών προγραμμάτων, διεθνών προγραμμάτων και λοιπών εκπαιδευτικών δράσεων') {
            return true;
        }

        $existing = Excursion::query()
            ->submitted()
            ->forYear($this->currentYear)
            ->forSchool($excursion->school)
            ->where('eidos_ekdromis', $excursion->eidos_ekdromis)
            ->where('tmimata', $excursion->tmimata)
            ->where('a_arithmos', $excursion->a_arithmos)
            ->first();

        return ! $existing || $existing->id === $excursion->id;
    }

    public function validatePupilPercentage(Excursion $excursion): bool
    {
        if ($excursion->eidos_ekdromis === 'Σχολικός Περίπατος' ||
            $excursion->eidos_ekdromis === 'Διδακτική επίσκεψη' ||
            $excursion->eidos_ekdromis === 'Συμμετοχή μαθητών/τριών σε διαγωνισμούς/εκδηλώσεις εσωτερικού' ||
            $excursion->eidos_ekdromis === 'Εκπαιδευτικών ανταλλαγών σε συνέχεια διακρατικών συμφωνιών/μνημονίων συνεργασίας/εκτελεστικών προγραμμάτων' ||
            $excursion->eidos_ekdromis === 'Αδελφοποιήσεων' ||
            $excursion->eidos_ekdromis === 'Εκπαιδευτικών προγραμμάτων της Γενικής Γραμματείας Θρησκευμάτων' ||
            $excursion->eidos_ekdromis === 'Ευρωπαϊκών προγραμμάτων δραστηριοτήτων/προγραμμάτων που δε γίνονται στο πλαίσιο του ευρωπαϊκού προγράμματος Erasmus' ||
            $excursion->eidos_ekdromis === 'Προγραμμάτων διεθνών οργανισμών' ||
            $excursion->eidos_ekdromis === 'Συμμετοχών σε διεθνείς συναντήσεις, συνέδρια, ημερίδες, διαγωνισμούς, μαθητικές επιστημονικές ολυμπιάδες και άλλες διεθνής εκδηλώσεις' ||
            $excursion->eidos_ekdromis === 'Προσκλήσεις σχολείων της περ.α του άρθρου 3 του ν. 4415/2016 (Α΄ 159)' ||
            $excursion->eidos_ekdromis === 'Βράβευσης με ταξίδι στο εξωτερικό κατόπιν συμμετοχής σε διαγωνιστική διαδικασία εγκεκριμένη από το Υπουργείο Παιδείας' ||
            $excursion->eidos_ekdromis === 'Πιλοτικών προγραμμάτων διεθνών σχολικών δικτύων που εγκρίνονται ή συντονίζονται από το Υπουργείο Παιδείας' ||
            $excursion->eidos_ekdromis === 'Επισκέψεων σε ερευνητικά κέντρα, εκπαιδευτικά ιδρύματα, πανεπιστήμια, κέντρα πολιτισμού και/ή αθλητισμού' ||
            $excursion->eidos_ekdromis === 'Επισκέψεων σε ευρωπαϊκούς θεσμούς/διεθνείς οργανώσεις κατόπιν σχετικής πρόσκλησης και αποδοχής τυχόν αιτήματος από το διεθνή οργανισμό' ||
            $excursion->eidos_ekdromis === 'Μετακίνηση μαθητών-τριών και εκπαιδευτικών με πρόγραμμα ERASMUS+' ||
            $excursion->eidos_ekdromis === 'Μετακίνηση εκπαιδευτικών με πρόγραμμα ERASMUS+' ||
            $excursion->eidos_ekdromis === 'Συμμετοχή μαθητών/τριών σε Σχολικές Αθλητικές Δραστηριότητες - Αγώνες' ||
            $excursion->eidos_ekdromis === self::ARTICLE_11_GENERAL_TITLE) {
            return true;
        }

        $pupilPercentage = ($excursion->ar_metakinoumenon / $excursion->ar_mathiton) * 100;

        if ($excursion->eidos_ekdromis === 'Επίσκεψη στη Βουλή των Ελλήνων') {
            return $pupilPercentage >= 50;
        }

        return $pupilPercentage >= 70;
    }
}
