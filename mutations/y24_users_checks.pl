my $old = <<'OLD';
        $DB->delete_records_select(
            'checklist_check',
            "userid $insql AND item $itsql",
            array_merge($inparams, $itparams)
        );

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y24 did not match";
