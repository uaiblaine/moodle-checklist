my $old = <<'OLD';
        $DB->delete_records_select(
            'checklist_comp_notification',
            "userid $insql AND checklistid = :checklistid",
            array_merge($inparams, ['checklistid' => $cm->instance])
        );

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y22 did not match";
