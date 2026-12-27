my $old = <<'OLD';
        $DB->delete_records_select(
            'checklist_comment_student',
            "usermodified $insql AND itemid $itsql",
            array_merge($inparams, $itparams)
        );

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y26 did not match";
