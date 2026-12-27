my $old = <<'OLD';
if ($item->is_heading() || !$item->is_shown($this->groupings)) {
            return false;
OLD
chop $old;
my $new = <<'NEW';
if (!$item->is_shown($this->groupings)) {
            return false;
NEW
chop $new;
s/\Q$old\E/$new/ or die "W02 did not match";
