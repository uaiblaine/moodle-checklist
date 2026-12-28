my $old = <<'OLD';
const MAX_BAR_SECTIONS = 5;
OLD
chop $old;
my $new = <<'NEW';
const MAX_BAR_SECTIONS = 6;
NEW
chop $new;
s/\Q$old\E/$new/ or die "S07 did not match";
