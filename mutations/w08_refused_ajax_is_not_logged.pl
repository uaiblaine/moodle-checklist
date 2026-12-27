my $old = <<'OLD';
        if (!array_intersect_key($changechecks, $allowed)) {
            return; // None
OLD
chop $old;
my $new = <<'NEW';
        if (false) {
            return; // None
NEW
chop $new;
s/\Q$old\E/$new/ or die "W08 did not match";
