my $old = <<'OLD';
        self::anonymise_teacher($itsql, $insql, array_merge($inparams, $itparams));

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y28 did not match";
