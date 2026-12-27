my $old = <<'OLD';
} else if (checklist_item::is_tracked_course($autoitem->linkcourseid)) {
OLD
chop $old;
my $new = <<'NEW';
} else if ($autoitem->linkcourseid) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "K06 did not match";
