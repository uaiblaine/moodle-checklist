my $old = <<'OLD';
($item->duetime == 0) || !$item->is_shown_to_everyone()) {
OLD
chop $old;
my $new = <<'NEW';
($item->duetime == 0)) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "E01 did not match";
