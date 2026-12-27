my $old = <<'OLD';
$this->linkablecourses = $this->can_link_courses() ? self::get_linkable_courses() : [];
OLD
chop $old;
my $new = <<'NEW';
$this->linkablecourses = self::get_linkable_courses();
NEW
chop $new;
s/\Q$old\E/$new/ or die "L06 did not match";
