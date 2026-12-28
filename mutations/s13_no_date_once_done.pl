my $old = <<'OLD';
        if ($item->is_heading() || $this->is_left($item)) {
OLD
chop $old;
my $new = <<'NEW';
        if (true) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "S13 did not match";
