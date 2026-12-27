my $old = <<'OLD';
if ($item->is_heading() || !$item->is_shown($this->groupings)) {
                continue;
            }
            if ($item->is_required()) {
OLD
chop $old;
my $new = <<'NEW';
if ($item->is_heading() || $item->hidden) {
                continue;
            }
            if ($item->is_required()) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "V06 did not match";
