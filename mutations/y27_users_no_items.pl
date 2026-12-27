my $old = <<'OLD';
        if (!$itemids) {
            return;
        }
        [$itsql
OLD
chop $old;
my $new = <<'NEW';
        [$itsql
NEW
chop $new;
s/\Q$old\E/$new/ or die "Y27 did not match";
