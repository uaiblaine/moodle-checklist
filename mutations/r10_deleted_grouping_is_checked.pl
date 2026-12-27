my $old = <<'OLD';
if (!$item->is_shown_to_everyone()) {
            $checkgroupings = true;
OLD
chop $old;
my $new = <<'NEW';
if ($item->groupingid && isset(groups_get_all_groupings($course->id)[$item->groupingid])) {
            $checkgroupings = true;
NEW
chop $new;
s/\Q$old\E/$new/ or die "R10 did not match";
