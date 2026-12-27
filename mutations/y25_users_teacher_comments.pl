my $old = <<'OLD';
        $DB->delete_records_select(
            'checklist_comment',
            "userid $insql AND itemid $itsql",
            array_merge($inparams, $itparams)
        );

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y25 did not match";
