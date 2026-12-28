my $old = <<'OLD';
const MIN_BAR_SECTIONS = 2;
OLD
chop $old;
my $new = <<'NEW';
const MIN_BAR_SECTIONS = 1;
NEW
chop $new;
s/\Q$old\E/$new/ or die "S06 did not match";
