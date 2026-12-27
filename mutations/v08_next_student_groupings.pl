my $old = <<'OLD';
            $this->groupings = $this->userid ? self::get_user_groupings($this->userid, $this->course->id) : false;
            $this->get_items();
OLD
chop $old;
my $new = <<'NEW';
            $this->get_items();
NEW
chop $new;
s/\Q$old\E/$new/ or die "V08 did not match";
